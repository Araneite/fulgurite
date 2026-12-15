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
        if (Schema::hasTable('fg_hosts')) {
            Schema::table('fg_hosts', function (Blueprint $table) {
                
                $table->userStamps(true);
                $table->softDeletes();
                
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumns('fg_hosts', ['created_by', 'updated_by', 'deleted_by'])) {
            Schema::table('fg_hosts', function (Blueprint $table) {
                $table->dropForeign(['created_by']);
                $table->dropForeign(['updated_by']);
                $table->dropForeign(['deleted_by']);
                
                $table->dropColumn(['created_by', 'updated_by', 'deleted_by', 'deleted_at']);
            });
        }
    }
};
