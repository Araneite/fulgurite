<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

abstract class FulguriteSchemaMigration extends Migration
{
    public $withinTransaction = false;

    protected function column(string $table, string $column): ?array
    {
        return array_column(Schema::getColumns($table), null, 'name')[$column] ?? null;
    }

    protected function defaultIs(?array $column, string $value): bool
    {
        return trim((string) ($column['default'] ?? ''), "'") === $value;
    }

    protected function index(string $table, array $columns, string $name, bool $unique = false): void
    {
        if (Schema::hasIndex($table, $columns, $unique ? 'unique' : null)) {
            return;
        }

        Schema::table($table, function (Blueprint $table) use ($columns, $name, $unique) {
            if ($unique) {
                $table->unique($columns, $name);
            } else {
                $table->index($columns, $name);
            }
        });
    }

    protected function foreign(
        string $table,
        array $columns,
        string $parent,
        array $references = ['id'],
        string $delete = 'restrict',
        ?string $name = null,
    ): void {
        $keys = array_values(array_filter(
            Schema::getForeignKeys($table),
            fn (array $key) => $key['columns'] === $columns,
        ));

        if (count($keys) === 1) {
            $key = $keys[0];
            if ($key['foreign_table'] === $parent
                && $key['foreign_columns'] === $references
                && $this->foreignRule($key['on_delete']) === $delete
                && $this->foreignRule($key['on_update']) === 'restrict') {
                return;
            }
        }

        $this->requireNoOrphans($table, $columns, $parent, $references);
        Schema::table($table, function (Blueprint $table) use ($keys, $columns, $parent, $references, $delete, $name) {
            foreach ($keys as $key) {
                $table->dropForeign($key['name'] ?? $columns);
            }

            $table->foreign($columns, $name)->references($references)->on($parent)->onDelete($delete);
        });
    }

    protected function foreignRule(string $rule): string
    {
        return $rule === 'no action' ? 'restrict' : $rule;
    }

    protected function requireNoOrphans(string $table, array $columns, string $parent, array $references): void
    {
        $query = DB::table($table.' as child');
        foreach ($columns as $column) {
            $query->whereNotNull('child.'.$column);
        }

        $hasOrphans = $query->whereNotExists(function ($query) use ($columns, $parent, $references) {
            $query->selectRaw('1')->from($parent.' as parent');
            foreach ($columns as $index => $column) {
                $query->whereColumn('child.'.$column, 'parent.'.$references[$index]);
            }
        })->exists();

        if ($hasOrphans) {
            throw new RuntimeException($table.' has invalid references to '.$parent.' for '.implode(', ', $columns).'.');
        }
    }

    protected function addId(string $table, string $column): void
    {
        if (! Schema::hasColumn($table, $column)) {
            Schema::table($table, fn (Blueprint $table) => $table->unsignedBigInteger($column)->nullable());
        }
    }

    protected function nullableId(string $table, string $column): void
    {
        $definition = $this->column($table, $column);
        if ($definition === null) {
            $this->addId($table, $column);
        } elseif (! $definition['nullable']) {
            Schema::table($table, fn (Blueprint $table) => $table->unsignedBigInteger($column)->nullable()->change());
        }
    }

    protected function requiredId(string $table, string $column): void
    {
        if (! $this->column($table, $column)['nullable']) {
            return;
        }

        if (DB::table($table)->whereNull($column)->exists()) {
            throw new RuntimeException("Populate {$table}.{$column} for existing rows before continuing.");
        }

        Schema::table($table, fn (Blueprint $table) => $table->unsignedBigInteger($column)->change());
    }

    protected function check(string $table, string $name, string $expression): void
    {
        $driver = DB::getDriverName();
        if (! in_array($driver, ['mariadb', 'mysql'], true)) {
            return;
        }

        $physicalTable = DB::getTablePrefix().$table;
        $exists = DB::table('information_schema.TABLE_CONSTRAINTS')
            ->where('TABLE_SCHEMA', DB::getDatabaseName())
            ->where('TABLE_NAME', $physicalTable)
            ->where('CONSTRAINT_NAME', $name)
            ->where('CONSTRAINT_TYPE', 'CHECK')
            ->exists();

        if (! $exists) {
            DB::statement("ALTER TABLE `{$physicalTable}` ADD CONSTRAINT `{$name}` CHECK ({$expression})");
        }
    }

    public function down(): void
    {
        throw new LogicException('This migration reconciles existing data and schema. Restore the previous database backup to revert it.');
    }
}
