<?php

use Illuminate\Support\Facades\DB;

require_once __DIR__.'/support/FulguriteSchemaMigration.php';

return new class extends FulguriteSchemaMigration
{
    public function up(): void
    {
        $scope = require __DIR__.'/2026_12_11_000001_add_project_scope_to_hosts_repos_and_jobs.php';
        $scope->up();

        foreach (['fg_hosts', 'fg_repos'] as $table) {
            $this->requiredId($table, 'project_id');
        }

        $this->index('fg_jobs', ['project_id', 'id'], 'fg_jobs_project_id_id_unique', unique: true);

        DB::transaction(function () {
            foreach (DB::table('fg_jobs')->lazyById() as $job) {
                $segments = explode(chr(92), $job->jobable_type);
                if (! in_array(strtolower(end($segments)), ['backup', 'backupjob'], true)) {
                    continue;
                }

                if ($job->source_host_id === null || $job->destination_repo_id === null) {
                    throw new RuntimeException("Populate the source host and destination repository for backup job {$job->id}.");
                }

                $hostProject = DB::table('fg_hosts')->where('id', $job->source_host_id)->value('project_id');
                $repoProject = DB::table('fg_repos')->where('id', $job->destination_repo_id)->value('project_id');
                if ($hostProject === null || $hostProject !== $repoProject
                    || ($job->project_id !== null && $job->project_id !== $hostProject)) {
                    throw new RuntimeException("Backup job {$job->id} must use a host and a repository from the same project.");
                }

                if (! DB::table('fg_backup_jobs')->where('id', $job->jobable_id)->exists()) {
                    throw new RuntimeException("Backup job {$job->id} has no backup configuration.");
                }

                if ($job->project_id === null) {
                    DB::table('fg_jobs')->where('id', $job->id)->update(['project_id' => $hostProject]);
                }
            }

            $duplicate = DB::table('fg_jobs')->select('jobable_type', 'jobable_id')
                ->groupBy('jobable_type', 'jobable_id')->havingRaw('COUNT(*) > 1')->first();
            if ($duplicate !== null) {
                throw new RuntimeException('Each job must have its own specialized configuration.');
            }
        });

        $this->index('fg_jobs', ['jobable_type', 'jobable_id'], 'fg_jobs_jobable_unique', unique: true);
        $this->check('fg_jobs', 'chk_fg_jobs_backup_scope', "LOWER(SUBSTRING_INDEX(jobable_type, CHAR(92), -1)) NOT IN ('backup', 'backupjob') OR (project_id IS NOT NULL AND source_host_id IS NOT NULL AND destination_repo_id IS NOT NULL)");
    }
};
