<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use LogicException;
use RuntimeException;
use Tests\TestCase;

class ProjectSchemaReconciliationTest extends TestCase
{
    private const CONNECTION = 'project_schema_test';

    private ?string $database = null;

    private string $originalConnection;

    protected function setUp(): void
    {
        parent::setUp();

        $this->originalConnection = DB::getDefaultConnection();
        $host = getenv('FULGURITE_MIGRATION_TEST_HOST');

        $config = $host ? [
            'driver' => 'mariadb',
            'host' => $host,
            'port' => getenv('FULGURITE_MIGRATION_TEST_PORT') ?: '3306',
            'username' => getenv('FULGURITE_MIGRATION_TEST_USERNAME') ?: 'root',
            'password' => getenv('FULGURITE_MIGRATION_TEST_PASSWORD') ?: '',
            'database' => '',
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'strict' => true,
            'engine' => 'InnoDB',
        ] : [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ];

        config(['database.connections.'.self::CONNECTION => $config]);

        if ($host) {
            $database = 'fg_migration_test_'.bin2hex(random_bytes(12));
            DB::connection(self::CONNECTION)->statement("CREATE DATABASE `{$database}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $this->database = $database;
            DB::purge(self::CONNECTION);
            config(['database.connections.'.self::CONNECTION.'.database' => $database]);
        }

        DB::setDefaultConnection(self::CONNECTION);
        Schema::clearResolvedInstance('db.schema');
    }

    protected function tearDown(): void
    {
        try {
            if ($this->database !== null) {
                DB::connection(self::CONNECTION)->statement("DROP DATABASE `{$this->database}`");
            }
        } finally {
            if (isset($this->originalConnection)) {
                DB::setDefaultConnection($this->originalConnection);
                Schema::clearResolvedInstance('db.schema');
                DB::purge(self::CONNECTION);
            }

            parent::tearDown();
        }
    }

    public function test_fresh_migrations_create_the_target_schema_and_reapplying_is_a_no_op(): void
    {
        $this->migrate();

        $this->assertFalse(Schema::hasTable('fg_customer_projects'));
        $this->assertFalse(Schema::hasTable('fg_project_roles'));
        $this->assertFalse(Schema::hasTable('fg_user_project_membership'));
        $this->assertFalse(Schema::hasColumn('fg_job_schedules', 'job_id'));
        $this->assertTrue(Schema::hasIndex('fg_user_roles', ['user_id', 'role_id'], 'unique'));
        $this->assertTrue(Schema::hasIndex('fg_job_runs', ['schedule_id', 'job_id', 'scheduled_for'], 'unique'));
        $this->assertForeignKey('fg_projects', ['customer_id'], 'fg_customers', ['id'], 'set null');
        $this->assertForeignKey('fg_projects', ['created_by'], 'fg_users', ['id'], 'set null');
        $this->assertForeignKey('fg_roles', ['project_id'], 'fg_projects', ['id'], 'restrict');
        $this->assertForeignKey('fg_jobs', ['project_id', 'source_host_id'], 'fg_hosts', ['project_id', 'id'], 'restrict');
        $this->assertForeignKey('fg_jobs', ['project_id', 'destination_repo_id'], 'fg_repos', ['project_id', 'id'], 'restrict');
        $this->assertForeignKey('fg_job_schedule_jobs', ['project_id', 'job_id'], 'fg_jobs', ['project_id', 'id'], 'cascade');
        $this->assertForeignKey('fg_job_runs', ['job_id'], 'fg_jobs', ['id'], 'restrict');
        $this->assertForeignKey('fg_restore_logs', ['project_id', 'host_id'], 'fg_hosts', ['project_id', 'id'], 'restrict');

        DB::enableQueryLog();
        try {
            foreach ($this->reconciliationFiles() as $file) {
                (require $file)->up();
            }

            $writes = array_filter(
                array_column(DB::getQueryLog(), 'query'),
                fn (string $sql) => preg_match('/^\s*(alter|create|drop|insert|update|delete|replace|rename)\b/i', $sql),
            );
            $this->assertSame([], $writes);
        } finally {
            DB::disableQueryLog();
        }
    }

    public function test_legacy_links_and_schedules_are_reconciled_without_losing_history(): void
    {
        $this->migrateLegacySchema();

        $user = User::factory()->create();
        $project = Project::factory()->create(['created_by' => $user->id]);
        $customer = DB::table('fg_customers')->insertGetId(['name' => 'Legacy Customer', 'slug' => 'legacy-customer']);
        $role = Role::factory()->create(['scope' => 'project', 'project_id' => $project->id]);

        DB::table('fg_customer_projects')->insert(['customer_id' => $customer, 'project_id' => $project->id]);
        DB::table('fg_user_project_membership')->insert([
            'user_id' => $user->id, 'project_id' => $project->id, 'role_id' => $role->id,
        ]);

        $job = DB::table('fg_jobs')->insertGetId([
            'name' => 'Legacy job', 'project_id' => $project->id, 'jobable_type' => 'fixture', 'jobable_id' => 1,
            'created_by' => $user->id,
        ]);
        $schedule = DB::table('fg_job_schedules')->insertGetId([
            'job_id' => $job, 'frequency_type' => 'interval', 'interval_hours' => '[1.5]',
            'run_days' => '[]', 'run_hours' => '[]',
        ]);
        $run = DB::table('fg_job_runs')->insertGetId([
            'job_id' => $job, 'trigger_type' => 'manual', 'status' => 'success', 'exit_code' => 0,
        ]);

        $this->migrate();

        $this->assertDatabaseHas('fg_projects', ['id' => $project->id, 'customer_id' => $customer]);
        $this->assertDatabaseHas('fg_user_roles', ['user_id' => $user->id, 'role_id' => $role->id]);
        $this->assertDatabaseHas('fg_customer_projects_legacy', ['project_id' => $project->id, 'customer_id' => $customer]);
        $this->assertDatabaseHas('fg_user_project_membership_legacy', ['role_id' => $role->id]);
        $this->assertDatabaseHas('fg_job_schedule_jobs', ['job_id' => $job, 'schedule_id' => $schedule, 'project_id' => $project->id]);
        $this->assertDatabaseHas('fg_job_schedules', ['id' => $schedule, 'interval_minutes' => 90]);
        $this->assertDatabaseHas('fg_job_runs', ['id' => $run, 'job_id' => $job, 'exit_code' => 0]);
    }

    public function test_conflicting_customer_links_are_left_for_manual_resolution(): void
    {
        $this->migrateLegacySchema();

        $project = Project::factory()->create();
        foreach (['customer-a', 'customer-b'] as $slug) {
            $customer = DB::table('fg_customers')->insertGetId(['name' => $slug, 'slug' => $slug]);
            DB::table('fg_customer_projects')->insert(['customer_id' => $customer, 'project_id' => $project->id]);
        }

        try {
            (require $this->reconciliationFiles()[0])->up();
            $this->fail('The reconciliation must stop on conflicting customer links.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('conflicting customer assignments', $exception->getMessage());
        }

        $this->assertDatabaseHas('fg_projects', ['id' => $project->id, 'customer_id' => null]);
        $this->assertDatabaseCount('fg_customer_projects', 2);
    }

    public function test_reconciliation_cannot_be_rolled_back_by_dropping_existing_data(): void
    {
        $this->migrate();

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Restore the previous database backup');

        (require $this->reconciliationFiles()[0])->down();
    }

    public function test_demo_seed_can_be_run_twice_without_overwriting_local_changes(): void
    {
        config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);
        $exitCode = Artisan::call('migrate:fresh', [
            '--database' => self::CONNECTION,
            '--seed' => true,
            '--force' => true,
        ]);
        $this->assertSame(0, $exitCode, Artisan::output());

        $project = Project::query()->where('slug', 'demo-finance')->firstOrFail();
        $operator = User::query()->where('username', 'ops_manager')->firstOrFail();
        $this->assertSame(2, $operator->roles()->where('project_id', $project->id)->count());
        $project->update(['description' => 'Edited in development']);

        $counts = [];
        foreach ([
            'fg_users', 'fg_projects', 'fg_hosts', 'fg_repos', 'fg_ssh_host_trusts',
            'fg_jobs', 'fg_backup_jobs', 'fg_copy_jobs', 'fg_job_schedules', 'fg_job_schedule_jobs',
            'fg_job_runs', 'fg_restore_logs', 'fg_retention_policies', 'fg_action_logs', 'fg_audit_identity_links',
        ] as $table) {
            $counts[$table] = DB::table($table)->count();
            $this->assertGreaterThan(0, $counts[$table]);
        }

        $this->seed(DatabaseSeeder::class);

        foreach ($counts as $table => $count) {
            $this->assertDatabaseCount($table, $count);
        }
        $this->assertSame('Edited in development', $project->fresh()->description);
    }

    private function migrate(array $options = []): void
    {
        $exitCode = Artisan::call('migrate', $options + ['--database' => self::CONNECTION, '--force' => true]);
        $this->assertSame(0, $exitCode, Artisan::output());
    }

    private function migrateLegacySchema(): void
    {
        $files = array_diff(glob(database_path('migrations/*.php')), $this->reconciliationFiles());
        $this->migrate(['--path' => array_values($files), '--realpath' => true]);

        Schema::create('fg_customer_projects', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('project_id');
            $table->unsignedBigInteger('customer_id');
            $table->softDeletes();
        });

        Schema::create('fg_user_project_membership', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('project_id');
            $table->unsignedBigInteger('role_id');
            $table->softDeletes();
        });
    }

    private function reconciliationFiles(): array
    {
        $files = glob(database_path('migrations/2026_12_13_21000[1-4]_*.php'));
        $this->assertCount(4, $files);

        return $files;
    }

    private function assertForeignKey(string $table, array $columns, string $parent, array $references, string $delete): void
    {
        $keys = array_values(array_filter(Schema::getForeignKeys($table), fn (array $key) => $key['columns'] === $columns));
        $this->assertCount(1, $keys);
        $this->assertSame($parent, $keys[0]['foreign_table']);
        $this->assertSame($references, $keys[0]['foreign_columns']);
        $this->assertSame($delete, str_replace('no action', 'restrict', $keys[0]['on_delete']));
    }
}
