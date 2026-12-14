<?php

use App\Enums\ActionLog\ActionLogProjectRelationContext;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

require_once __DIR__.'/support/FulguriteSchemaMigration.php';

return new class extends FulguriteSchemaMigration
{
    public function up(): void
    {
        if (! Schema::hasTable('fg_action_log_projects')) {
            Schema::create('fg_action_log_projects', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('action_log_id');
                $table->unsignedBigInteger('project_id')->nullable();
                $table->unsignedBigInteger('project_id_snapshot');
                $table->string('project_name_snapshot');
                $table->enum('context', ActionLogProjectRelationContext::values())->default(ActionLogProjectRelationContext::related->value);
            });
        }

        $this->index('fg_action_log_projects', ['action_log_id', 'project_id_snapshot', 'context'], 'fg_action_log_projects_unique_context', unique: true);
        $this->index('fg_action_log_projects', ['project_id'], 'fg_action_log_projects_project_id_index');
        $this->index('fg_action_log_projects', ['project_id_snapshot'], 'fg_action_log_projects_project_id_snapshot_index');
        $this->foreign('fg_action_log_projects', ['action_log_id'], 'fg_action_logs', delete: 'cascade');
        $this->foreign('fg_action_log_projects', ['project_id'], 'fg_projects', delete: 'set null');
    }
};
