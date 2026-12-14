<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

require_once __DIR__.'/support/FulguriteSchemaMigration.php';

return new class extends FulguriteSchemaMigration
{
    public function up(): void
    {
        $this->addId('fg_projects', 'customer_id');
        $this->addId('fg_users', 'customer_id');
        $this->nullableId('fg_roles', 'project_id');

        DB::transaction(function () {
            $this->reconcileCustomers();
            $this->validateProjectRoles();
            $this->reconcileMemberships();
        });

        $description = $this->column('fg_projects', 'description');
        $length = DB::getDriverName() === 'sqlite' ? 'length' : 'char_length';
        if (DB::table('fg_projects')->whereNull('description')->orWhereRaw("{$length}(description) > 255")->exists()) {
            throw new RuntimeException('Each project needs a description of at most 255 characters.');
        }

        $isShortDescription = $description['type'] === 'varchar(255)'
            || (DB::getDriverName() === 'sqlite' && $description['type_name'] === 'varchar');
        if (! $isShortDescription || $description['nullable']) {
            Schema::table('fg_projects', fn (Blueprint $table) => $table->string('description', 255)->change());
        }

        $statusPage = $this->column('fg_projects', 'status_page_enabled');
        if ($statusPage['nullable'] || ! $this->defaultIs($statusPage, '0')) {
            DB::table('fg_projects')->whereNull('status_page_enabled')->update(['status_page_enabled' => false]);
            Schema::table('fg_projects', fn (Blueprint $table) => $table->boolean('status_page_enabled')->default(false)->change());
        }

        $level = $this->column('fg_roles', 'level');
        if ($level['nullable'] || ! $this->defaultIs($level, '100')) {
            DB::table('fg_roles')->whereNull('level')->update(['level' => 100]);
            Schema::table('fg_roles', fn (Blueprint $table) => $table->integer('level')->default(100)->change());
        }

        $this->foreign('fg_roles', ['project_id'], 'fg_projects');
        $this->index('fg_roles', ['project_id'], 'fg_roles_project_id_index');
        $this->check('fg_roles', 'chk_roles_scope_project', "(scope = 'system' AND project_id IS NULL) OR (scope = 'project' AND project_id IS NOT NULL)");

        foreach (['fg_projects', 'fg_users', 'fg_customer_billing_profiles', 'fg_customer_billing_contacts'] as $table) {
            $this->nullableId($table, 'customer_id');
            $this->foreign($table, ['customer_id'], 'fg_customers', delete: 'set null');
            $this->index($table, ['customer_id'], $table.'_customer_id_index');
        }

        $this->detachUserReferences();
        $this->foreign('fg_user_roles', ['user_id'], 'fg_users', delete: 'cascade');
        $this->foreign('fg_user_roles', ['role_id'], 'fg_roles');
        $this->index('fg_user_roles', ['user_id', 'role_id'], 'fg_user_roles_user_id_role_id_unique', unique: true);
        $this->index('fg_user_roles', ['role_id'], 'fg_user_roles_role_id_index');

        foreach (['fg_customer_projects', 'fg_project_roles', 'fg_user_project_membership'] as $legacy) {
            $this->archiveLegacyTable($legacy);
        }
    }

    private function detachUserReferences(): void
    {
        $auditColumns = ['created_by', 'updated_by', 'deleted_by'];
        $references = [
            'fg_projects' => $auditColumns,
            'fg_users' => $auditColumns,
            'fg_customers' => $auditColumns,
            'fg_repos' => $auditColumns,
            'fg_jobs' => $auditColumns,
            'fg_alert_logs' => $auditColumns,
            'fg_storage_targets' => $auditColumns,
            'fg_secret_refs' => $auditColumns,
            'fg_hook_scripts' => $auditColumns,
            'fg_template_sets' => $auditColumns,
            'fg_action_logs' => ['user_id'],
            'fg_activity_logs' => ['user_id'],
            'fg_active_sessions' => ['user_id'],
            'fg_contacts' => ['user_id'],
            'fg_user_settings' => ['user_id'],
            'fg_user_invitations' => ['invited_by', 'accepted_user_id'],
            'fg_ssh_host_trusts' => ['approved_by'],
            'fg_theme_requests' => ['requested_by', 'reviewed_by'],
            'fg_notifications_inbox' => ['user_id'],
            'fg_app_settings' => ['updated_by'],
        ];

        foreach ($references as $table => $columns) {
            foreach ($columns as $column) {
                if (Schema::hasColumn($table, $column)) {
                    $this->nullableId($table, $column);
                    $this->foreign($table, [$column], 'fg_users', delete: 'set null');
                }
            }
        }
    }

    private function reconcileCustomers(): void
    {
        if (! Schema::hasTable('fg_customer_projects')) {
            return;
        }

        foreach (DB::table('fg_customer_projects')->whereNull('deleted_at')->orderBy('id')->cursor() as $link) {
            $project = DB::table('fg_projects')->where('id', $link->project_id)->first();
            if ($project === null || ! DB::table('fg_customers')->where('id', $link->customer_id)->exists()) {
                throw new RuntimeException("Invalid customer link {$link->id}.");
            }

            if ($project->customer_id === null) {
                DB::table('fg_projects')->where('id', $project->id)->update(['customer_id' => $link->customer_id]);
            } elseif ((string) $project->customer_id !== (string) $link->customer_id) {
                throw new RuntimeException("Project {$project->id} has conflicting customer assignments.");
            }
        }
    }

    private function validateProjectRoles(): void
    {
        if (Schema::hasTable('fg_project_roles')) {
            $this->requireNoOrphans('fg_project_roles', ['project_id', 'role_id'], 'fg_roles', ['project_id', 'id']);
        }
    }

    private function reconcileMemberships(): void
    {
        if (Schema::hasTable('fg_user_project_membership')) {
            $members = DB::table('fg_user_project_membership as membership')
                ->leftJoin('fg_roles as role', 'role.id', '=', 'membership.role_id')
                ->select('membership.*', 'role.scope', 'role.project_id as role_project_id', 'role.deleted_at as role_deleted_at');

            foreach ($members->whereNull('membership.deleted_at')->orderBy('membership.id')->cursor() as $member) {
                if ($member->scope !== 'project' || (string) $member->role_project_id !== (string) $member->project_id
                    || $member->role_deleted_at !== null
                    || ! DB::table('fg_users')->where('id', $member->user_id)->exists()) {
                    throw new RuntimeException("Invalid project membership {$member->id}.");
                }

                $assignment = ['user_id' => $member->user_id, 'role_id' => $member->role_id];
                if (! DB::table('fg_user_roles')->where($assignment)->exists()) {
                    DB::table('fg_user_roles')->insert($assignment);
                }
            }

            $revokedAssignment = DB::table('fg_user_project_membership as revoked')
                ->join('fg_user_roles as assignment', function ($join) {
                    $join->on('revoked.user_id', '=', 'assignment.user_id')->on('revoked.role_id', '=', 'assignment.role_id');
                })
                ->whereNotNull('revoked.deleted_at')
                ->whereNotExists(function ($query) {
                    $query->selectRaw('1')->from('fg_user_project_membership as active')
                        ->whereColumn('active.user_id', 'revoked.user_id')
                        ->whereColumn('active.role_id', 'revoked.role_id')
                        ->whereColumn('active.project_id', 'revoked.project_id')
                        ->whereNull('active.deleted_at');
                })->exists();

            if ($revokedAssignment) {
                throw new RuntimeException('Reconcile revoked project memberships that still grant a role through fg_user_roles.');
            }
        }

        $duplicate = DB::table('fg_user_roles')->select('user_id', 'role_id')
            ->groupBy('user_id', 'role_id')->havingRaw('COUNT(*) > 1')->first();
        if ($duplicate !== null) {
            throw new RuntimeException('Merge duplicate user and role assignments in fg_user_roles before adding the unique index.');
        }
    }

    private function archiveLegacyTable(string $table): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        $archive = $table.'_legacy';
        if (Schema::hasTable($archive)) {
            throw new RuntimeException("Resolve the existing {$archive} archive before continuing.");
        }

        foreach (Schema::getForeignKeys($table) as $key) {
            Schema::table($table, fn (Blueprint $table) => $table->dropForeign($key['name'] ?? $key['columns']));
        }

        Schema::rename($table, $archive);
    }
};
