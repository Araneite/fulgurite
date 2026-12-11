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
        // Correct relation to fg_users
        Schema::table('fg_projects', function (Blueprint $table) {
            if (Schema::hasColumn('fg_projects', 'created_by')) {
                $table->dropForeign(['created_by']);
                $table->foreign('created_by')->references('id')->on('fg_users')->cascadeOnDelete();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('fg_users', function (Blueprint $table) {
            if (Schema::hasColumn('fg_users', 'created_by')) {
                $table->dropForeign(['created_by']);
                $table->foreign('created_by')->references('id')->on('fg_users')->nullOnDelete();
            }
        });
    }
};
