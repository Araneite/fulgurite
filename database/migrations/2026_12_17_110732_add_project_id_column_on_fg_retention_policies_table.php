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
        Schema::table('fg_retention_policies', function (Blueprint $table) {
            $table->unsignedBigInteger('project_id')->nullable();
            
            $table->foreign('project_id')->references('id')->on('fg_projects')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('fg_retention_policies', function (Blueprint $table) {
            $table->dropForeign(['project_id']);
            
            $table->dropColumn('project_id');
        });
    }
};
