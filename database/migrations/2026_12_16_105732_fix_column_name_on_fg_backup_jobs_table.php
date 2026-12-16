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
        
        if (Schema::hasColumn('fg_backup_jobs', 'rentention_policy_id')) {
            Schema::table('fg_backup_jobs', function (Blueprint $table) {
                $table->dropForeign(['rentention_policy_id']);
                $table->dropColumn('rentention_policy_id');
                
                $table->unsignedBigInteger('retention_policy_id')->nullable();
                $table->foreign('retention_policy_id')->references('id')->on('fg_retention_policies');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('fg_backup_jobs', 'retention_policy_id')) {
            Schema::table('fg_backup_jobs', function (Blueprint $table) {
                $table->dropForeign(['retention_policy_id']);
                $table->dropColumn('retention_policy_id');
                
                $table->unsignedBigInteger('rentention_policy_id')->nullable();
                $table->foreign('rentention_policy_id')->references('id')->on('fg_retention_policies');
            });
        }
    }
};
