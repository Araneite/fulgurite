<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('fg_action_logs', 'archived')) {
            Schema::table('fg_action_logs', fn (Blueprint $table) => $table->boolean('archived')->default(false)->after('method'));
        }

        if (! Schema::hasIndex('fg_action_logs', ['archived'])) {
            Schema::table('fg_action_logs', fn (Blueprint $table) => $table->index('archived'));
        }
    }

    public function down(): void
    {
        throw new LogicException('The archived column may predate this migration.');
    }
};
