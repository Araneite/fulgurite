<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $trustProjects = $this->trustProjects();
        $policyProjects = $this->policyProjects();

        foreach (DB::table('fg_copy_jobs')->select('id', 'job_id')->lazyById() as $copy) {
            $job = DB::table('fg_jobs')->where('id', $copy->job_id)->first();

            if ($job === null || (int) $job->jobable_id !== (int) $copy->id
                || ! in_array($job->jobable_type, ['copy', 'App\\Models\\CopyJob'], true)) {
                throw new RuntimeException("Copy configuration {$copy->id} does not match its parent job.");
            }
        }

        foreach (['backup' => 'App\\Models\\BackupJob', 'copy' => 'App\\Models\\CopyJob'] as $alias => $class) {
            foreach (DB::table('fg_jobs')->where('jobable_type', $class)->lazyById() as $job) {
                if (DB::table('fg_jobs')->where('jobable_type', $alias)->where('jobable_id', $job->jobable_id)->exists()) {
                    throw new RuntimeException("Multiple jobs own the configuration for job {$job->id}.");
                }
            }
        }

        foreach (['backup' => 'App\\Models\\BackupJob', 'copy' => 'App\\Models\\CopyJob'] as $alias => $class) {
            DB::table('fg_jobs')->where('jobable_type', $class)->update(['jobable_type' => $alias]);
        }

        DB::table('fg_job_runs')->where('status', 'complete')->update(['status' => 'success']);

        foreach ([
            'fg_secret_refs' => 'owner_type',
            'fg_storage_targets' => 'owner_type',
            'fg_hookables' => 'hookable_type',
            'fg_notification_events' => 'context_type',
            'fg_storage_measurements' => 'target_type',
        ] as $table => $column) {
            DB::table($table)->where($column, 'App\\Models\\Repos')
                ->update([$column => 'App\\Models\\Repository']);
        }

        foreach ($policyProjects as $id => $projectId) {
            DB::table('fg_retention_policies')->where('id', $id)->update(['project_id' => $projectId]);
        }

        Schema::table('fg_copy_jobs', function (Blueprint $table): void {
            $table->dropForeign(['job_id']);
            $table->dropColumn('job_id');
        });

        Schema::table('fg_hosts', function (Blueprint $table): void {
            $table->json('restore_allowed_paths')->nullable();
            $table->boolean('restore_origin_enabled')->default(false);
        });

        Schema::table('fg_ssh_host_trusts', function (Blueprint $table): void {
            $table->unsignedBigInteger('project_id')->nullable();
            $table->string('approved_key_type')->nullable()->change();
            $table->string('approved_fingerprint')->nullable()->change();
            $table->unsignedBigInteger('approved_key_ref')->nullable()->change();
            $table->unsignedBigInteger('detected_key_ref')->nullable()->change();
            $table->unsignedBigInteger('approved_by')->nullable()->change();
        });

        foreach ($trustProjects as $id => $projectId) {
            DB::table('fg_ssh_host_trusts')->where('id', $id)->update(['project_id' => $projectId]);
        }

        Schema::table('fg_ssh_host_trusts', function (Blueprint $table): void {
            $table->unsignedBigInteger('project_id')->change();
            $table->foreign('project_id')->references('id')->on('fg_projects')->restrictOnDelete();
            $table->unique(['project_id', 'remote_host', 'remote_port'], 'fg_ssh_host_trust_endpoint_unique');
        });
    }

    private function trustProjects(): array
    {
        $projects = [];
        $endpoints = [];

        foreach (DB::table('fg_ssh_host_trusts')->lazyById() as $trust) {
            $matches = DB::table('fg_hosts')->where('hostname', $trust->remote_host)
                ->where('port', $trust->remote_port)->distinct()->pluck('project_id');
            $endpoint = strtolower($trust->remote_host).':'.$trust->remote_port;

            if ($matches->count() !== 1 || isset($endpoints[$matches->first()][$endpoint])) {
                throw new RuntimeException("Resolve the project or duplicate endpoint for SSH approval {$trust->id} before migrating.");
            }

            $projects[$trust->id] = $matches->first();
            $endpoints[$matches->first()][$endpoint] = true;
        }

        return $projects;
    }

    private function policyProjects(): array
    {
        $projects = [];

        foreach (DB::table('fg_retention_policies')->where('is_system', false)->whereNull('project_id')->lazyById() as $policy) {
            $matches = DB::table('fg_jobs as jobs')
                ->join('fg_backup_jobs as backups', 'backups.id', '=', 'jobs.jobable_id')
                ->whereIn('jobs.jobable_type', ['backup', 'App\\Models\\BackupJob'])
                ->where('backups.retention_policy_id', $policy->id)
                ->distinct()->pluck('jobs.project_id');

            if ($matches->count() > 1) {
                throw new RuntimeException("Assign retention policy {$policy->id} to a project before migrating.");
            }

            if ($matches->isNotEmpty()) {
                $projects[$policy->id] = $matches->first();
            }
        }

        return $projects;
    }

    public function down(): void
    {
        throw new RuntimeException('This migration reconciles ownership data and cannot be reversed automatically.');
    }
};
