<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

require_once __DIR__.'/support/FulguriteSchemaMigration.php';

return new class extends FulguriteSchemaMigration
{
    public function up(): void
    {
        $this->reconcileJobRuns();
        $this->reconcileRestores();

        $archived = require __DIR__.'/2026_12_11_225302_add_archived_column_in_fg_action_logs_table.php';
        $archived->up();

        $actionLogProjects = require __DIR__.'/2026_12_11_231957_create_fg_action_log_projects_table.php';
        $actionLogProjects->up();
    }

    private function reconcileJobRuns(): void
    {
        $this->addId('fg_job_runs', 'schedule_id');
        $this->addId('fg_job_runs', 'snapshot_repo_id');

        if (! Schema::hasColumn('fg_job_runs', 'snapshot_id')) {
            Schema::table('fg_job_runs', fn (Blueprint $table) => $table->char('snapshot_id', 64)->nullable());
        }

        $status = $this->column('fg_job_runs', 'status');
        if (! $this->defaultIs($status, 'pending') || $status['nullable']
            || (DB::getDriverName() !== 'sqlite' && $status['type'] !== 'varchar(32)')) {
            if (DB::table('fg_job_runs')->whereNull('status')
                ->orWhereNotIn('status', ['pending', 'running', 'success', 'failed', 'canceled'])->exists()) {
                throw new RuntimeException('Resolve unrecognized job run statuses before migrating.');
            }

            Schema::table('fg_job_runs', fn (Blueprint $table) => $table->string('status', 32)->default('pending')->change());
        }

        if (DB::getDriverName() !== 'sqlite' && ! str_contains($this->column('fg_job_runs', 'attempts')['type'], 'unsigned')) {
            if (DB::table('fg_job_runs')->where('attempts', '<', 0)->exists()) {
                throw new RuntimeException('Resolve negative job run attempt counts before migrating.');
            }

            Schema::table('fg_job_runs', fn (Blueprint $table) => $table->unsignedInteger('attempts')->default(0)->change());
        }

        $exitCode = $this->column('fg_job_runs', 'exit_code');
        if (! $exitCode['nullable'] || $this->defaultIs($exitCode, '0')) {
            Schema::table('fg_job_runs', fn (Blueprint $table) => $table->integer('exit_code')->nullable()->change());
        }

        $this->foreign('fg_job_runs', ['job_id'], 'fg_jobs');
        $this->foreign('fg_job_runs', ['schedule_id'], 'fg_job_schedules', delete: 'set null');
        $this->foreign('fg_job_runs', ['snapshot_repo_id'], 'fg_repos');
        $this->index('fg_job_runs', ['schedule_id', 'job_id', 'scheduled_for'], 'fg_job_runs_schedule_job_due_unique', unique: true);
        $this->index('fg_job_runs', ['job_id', 'created_at'], 'fg_job_runs_job_created_index');
        $this->index('fg_job_runs', ['status', 'scheduled_for'], 'fg_job_runs_status_due_index');
        $this->index('fg_job_runs', ['snapshot_repo_id', 'snapshot_id'], 'fg_job_runs_repo_snapshot_index');
        $this->check('fg_job_runs', 'chk_fg_job_runs_status', "status IN ('pending', 'running', 'success', 'failed', 'canceled')");
    }

    private function reconcileRestores(): void
    {
        $this->addId('fg_restore_logs', 'project_id');

        DB::table('fg_restore_logs')->whereNull('project_id')->select('id', 'repo_id')->lazyById()
            ->each(function ($restore) {
                $project = DB::table('fg_repos')->where('id', $restore->repo_id)->value('project_id');
                if ($project === null) {
                    throw new RuntimeException("Resolve the project for restore {$restore->id} and its repository.");
                }

                DB::table('fg_restore_logs')->where('id', $restore->id)->update(['project_id' => $project]);
            });

        $this->requiredId('fg_restore_logs', 'project_id');
        $this->nullableId('fg_restore_logs', 'host_id');
        $this->nullableId('fg_restore_logs', 'restored_by');

        if (! $this->defaultIs($this->column('fg_restore_logs', 'status'), 'pending')) {
            Schema::table('fg_restore_logs', fn (Blueprint $table) => $table
                ->enum('status', ['pending', 'running', 'success', 'failed', 'canceled'])->default('pending')->change());
        }

        $this->index('fg_restore_logs', ['project_id', 'repo_id'], 'fg_restore_logs_project_repo_index');
        $this->index('fg_restore_logs', ['project_id', 'host_id'], 'fg_restore_logs_project_host_index');
        $this->foreign('fg_restore_logs', ['project_id'], 'fg_projects');
        $this->foreign('fg_restore_logs', ['project_id', 'repo_id'], 'fg_repos', ['project_id', 'id']);
        $this->foreign('fg_restore_logs', ['project_id', 'host_id'], 'fg_hosts', ['project_id', 'id']);
        $this->foreign('fg_restore_logs', ['restored_by'], 'fg_users', delete: 'set null');
        $this->check('fg_restore_logs', 'chk_fg_restore_logs_remote_host', "destination_type <> 'remote' OR host_id IS NOT NULL");
    }
};
