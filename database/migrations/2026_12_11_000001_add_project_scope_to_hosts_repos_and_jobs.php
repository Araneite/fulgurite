<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['fg_hosts', 'fg_repos'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->foreignId('project_id')->nullable()->constrained('fg_projects')->restrictOnDelete();
                $table->unique(['project_id', 'id']);
            });
        }

        Schema::table('fg_jobs', function (Blueprint $table) {
            $table->foreignId('project_id')->nullable()->constrained('fg_projects')->restrictOnDelete();
            $table->foreignId('source_host_id')->nullable();
            $table->foreignId('destination_repo_id')->nullable();

            $table->index(['project_id', 'source_host_id']);
            $table->index(['project_id', 'destination_repo_id']);

            $table->foreign(['project_id', 'source_host_id'])
                ->references(['project_id', 'id'])->on('fg_hosts')->restrictOnDelete();

            $table->foreign(['project_id', 'destination_repo_id'])
                ->references(['project_id', 'id'])->on('fg_repos')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('fg_jobs', function (Blueprint $table) {
            $table->dropForeign(['project_id', 'source_host_id']);
            $table->dropForeign(['project_id', 'destination_repo_id']);
            $table->dropForeign(['project_id']);
            $table->dropIndex(['project_id', 'source_host_id']);
            $table->dropIndex(['project_id', 'destination_repo_id']);
            $table->dropColumn(['project_id', 'source_host_id', 'destination_repo_id']);
        });

        foreach (['fg_repos', 'fg_hosts'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropForeign(['project_id']);
                $table->dropUnique(['project_id', 'id']);
                $table->dropColumn('project_id');
            });
        }
    }
};
