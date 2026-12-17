<?php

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
        Schema::table('fg_job_schedules', function (Blueprint $table) {
            $table->softDeletes()->after('updated_at');
            
            $table->userStamps(true);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('fg_job_schedules', function (Blueprint $table) {
            $table->dropSoftDeletes();
            
            $table->dropForeign(['created_by']);
            $table->dropForeign(['updated_by']);
            $table->dropForeign(['deleted_by']);
            
            $table->dropColumn(['created_by', 'updated_by', 'deleted_by']);
        });
    }
};
