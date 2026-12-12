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
        Schema::table('fg_action_logs', function (Blueprint $table) {
            $table->boolean('archived')->default(false)->after('method');
            $table->index('archived');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('fg_action_logs', function (Blueprint $table) {
            $table->dropIndex(['archived']);
            $table->dropColumn('archived');
        });
    }
};
