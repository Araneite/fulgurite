<?php


require_once __DIR__.'/support/FulguriteSchemaMigration.php';

return new class extends FulguriteSchemaMigration
{
    public function up(): void
    {
        foreach (['fg_hosts', 'fg_repos'] as $table) {
            $this->addId($table, 'project_id');
            $this->index($table, ['project_id', 'id'], $table.'_project_id_id_unique', unique: true);
            $this->foreign($table, ['project_id'], 'fg_projects');
        }

        foreach (['project_id', 'source_host_id', 'destination_repo_id'] as $column) {
            $this->addId('fg_jobs', $column);
        }

        $this->index('fg_jobs', ['project_id', 'source_host_id'], 'fg_jobs_project_id_source_host_id_index');
        $this->index('fg_jobs', ['project_id', 'destination_repo_id'], 'fg_jobs_project_id_destination_repo_id_index');
        $this->foreign('fg_jobs', ['project_id'], 'fg_projects');
        $this->foreign('fg_jobs', ['project_id', 'source_host_id'], 'fg_hosts', ['project_id', 'id']);
        $this->foreign('fg_jobs', ['project_id', 'destination_repo_id'], 'fg_repos', ['project_id', 'id']);
    }
};
