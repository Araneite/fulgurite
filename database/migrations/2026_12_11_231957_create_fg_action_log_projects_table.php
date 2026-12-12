<?php

use App\Enums\ActionLog\ActionLogProjectRelationContext;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('fg_action_log_projects', function (Blueprint $table) {
            $table->id();
            
            $table->foreignId('action_log_id')
                ->constrained('fg_action_logs')
                ->cascadeOnDelete();
            
            $table->foreignId('project_id')
                ->nullable()
                ->constrained('fg_projects')
                ->nullOnDelete();
            
            $table->unsignedBigInteger('project_id_snapshot'); // Snapshot of the project id at the moment of log
            $table->string('project_name_snapshot'); // Snapshot of the name at the moment of log
            $table->enum('context', ActionLogProjectRelationContext::values())->default(ActionLogProjectRelationContext::related->value); // 
            
            $table->unique(
                ['action_log_id', 'project_id_snapshot', 'context'],
                'fg_action_log_projects_unique_context'
            );
            
            $table->index('project_id');
            $table->index('project_id_snapshot');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fg_action_log_projects');
    }
};
