<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

require_once __DIR__.'/support/FulguriteSchemaMigration.php';

return new class extends FulguriteSchemaMigration
{
    public function up(): void
    {
        $this->addId('fg_job_schedules', 'project_id');
        $this->addScheduleColumns();

        $frequency = $this->column('fg_job_schedules', 'frequency_type');
        if ($frequency['type'] !== 'varchar(16)' && ! (DB::getDriverName() === 'sqlite' && $frequency['type_name'] === 'varchar')) {
            Schema::table('fg_job_schedules', fn (Blueprint $table) => $table->string('frequency_type', 16)->change());
        }

        if (DB::table('fg_job_schedules')->whereNotIn('frequency_type', ['daily', 'weekly', 'monthly', 'interval'])->exists()) {
            throw new RuntimeException('Resolve legacy frequencies such as "daily, weekly" before migrating schedules.');
        }

        $legacy = Schema::hasColumn('fg_job_schedules', 'job_id');
        $this->normalizeScheduleData($legacy);

        $this->requiredId('fg_job_schedules', 'project_id');
        $this->index('fg_job_schedules', ['project_id', 'id'], 'fg_job_schedules_project_id_id_unique', unique: true);
        $this->index('fg_job_schedules', ['enabled', 'next_run_at'], 'fg_job_schedules_enabled_next_run_at_index');
        $this->foreign('fg_job_schedules', ['project_id'], 'fg_projects');
        $this->createScheduleLinks();

        if ($legacy) {
            DB::table('fg_job_schedules')->whereNotNull('job_id')->select('id', 'project_id', 'job_id')
                ->lazyById()->each(function ($schedule) {
                    $link = ['schedule_id' => $schedule->id, 'job_id' => $schedule->job_id];
                    if (! DB::table('fg_job_schedule_jobs')->where($link)->where('project_id', $schedule->project_id)->exists()) {
                        DB::table('fg_job_schedule_jobs')->insert($link + ['project_id' => $schedule->project_id]);
                    }
                });

            foreach (Schema::getForeignKeys('fg_job_schedules') as $key) {
                if ($key['columns'] === ['job_id']) {
                    Schema::table('fg_job_schedules', fn (Blueprint $table) => $table->dropForeign($key['name'] ?? ['job_id']));
                }
            }

            Schema::table('fg_job_schedules', fn (Blueprint $table) => $table->dropColumn('job_id'));
        }

        if (Schema::hasColumn('fg_job_schedules', 'interval_hours')) {
            Schema::table('fg_job_schedules', fn (Blueprint $table) => $table->dropColumn('interval_hours'));
        }

        $this->check('fg_job_schedules', 'chk_fg_job_schedules_frequency', <<<'SQL'
            (frequency_type = 'interval' AND interval_minutes IS NOT NULL AND interval_minutes > 0 AND run_days IS NULL AND run_hours IS NULL)
            OR (frequency_type = 'daily' AND interval_minutes IS NULL AND run_days IS NULL AND run_hours IS NOT NULL)
            OR (frequency_type IN ('weekly', 'monthly') AND interval_minutes IS NULL AND run_days IS NOT NULL AND run_hours IS NOT NULL)
            SQL);
    }

    private function addScheduleColumns(): void
    {
        foreach (['enabled', 'timezone', 'interval_minutes'] as $column) {
            if (! Schema::hasColumn('fg_job_schedules', $column)) {
                Schema::table('fg_job_schedules', function (Blueprint $table) use ($column) {
                    match ($column) {
                        'enabled' => $table->boolean('enabled')->default(true),
                        'timezone' => $table->string('timezone', 64)->default('UTC'),
                        'interval_minutes' => $table->unsignedInteger('interval_minutes')->nullable(),
                    };
                });
            }
        }
    }

    private function normalizeScheduleData(bool $legacy): void
    {
        $hasHours = Schema::hasColumn('fg_job_schedules', 'interval_hours');

        // Make obsolete calendar fields nullable before normalizing legacy rows.
        foreach (['run_days', 'run_hours'] as $column) {
            if (! $this->column('fg_job_schedules', $column)['nullable']) {
                Schema::table('fg_job_schedules', fn (Blueprint $table) => $table->json($column)->nullable()->change());
            }
        }

        DB::transaction(function () use ($legacy, $hasHours) {
            foreach (DB::table('fg_job_schedules')->lazyById() as $schedule) {
                $changes = [];
                if ($legacy && $schedule->job_id !== null) {
                    $project = DB::table('fg_jobs')->where('id', $schedule->job_id)->value('project_id');

                    if ($project === null || ($schedule->project_id !== null && $schedule->project_id !== $project)) {
                        throw new RuntimeException("Resolve the project for schedule {$schedule->id} and its job.");
                    }

                    if ($schedule->project_id === null) {
                        $changes['project_id'] = $project;
                    }
                }

                if ($schedule->frequency_type === 'interval' && $schedule->interval_minutes === null && $hasHours) {
                    $hours = json_decode($schedule->interval_hours ?? 'null', true, flags: JSON_THROW_ON_ERROR);
                    if (is_array($hours) && array_is_list($hours) && count($hours) === 1) {
                        $hours = $hours[0];
                    }

                    if (! is_numeric($hours) || $hours <= 0 || $hours * 60 > 4294967295 || floor($hours * 60) != $hours * 60) {
                        throw new RuntimeException("Resolve the interval for schedule {$schedule->id}.");
                    }

                    $changes['interval_minutes'] = (int) ($hours * 60);
                }

                if ($legacy || $hasHours) {
                    if (in_array($schedule->frequency_type, ['daily', 'interval'], true) && $schedule->run_days !== null) {
                        $changes['run_days'] = null;
                    }
                    if ($schedule->frequency_type === 'interval' && $schedule->run_hours !== null) {
                        $changes['run_hours'] = null;
                    }
                }

                if ($changes !== []) {
                    DB::table('fg_job_schedules')->where('id', $schedule->id)->update($changes);
                }
            }
        });
    }

    private function createScheduleLinks(): void
    {
        if (! Schema::hasTable('fg_job_schedule_jobs')) {
            Schema::create('fg_job_schedule_jobs', function (Blueprint $table) {
                $table->unsignedBigInteger('project_id');
                $table->unsignedBigInteger('schedule_id');
                $table->unsignedBigInteger('job_id');
                $table->primary(['schedule_id', 'job_id']);
            });
        }

        foreach (['project_id', 'schedule_id', 'job_id'] as $column) {
            $this->addId('fg_job_schedule_jobs', $column);
            $this->requiredId('fg_job_schedule_jobs', $column);
        }

        $this->index('fg_job_schedule_jobs', ['schedule_id', 'job_id'], 'fg_job_schedule_jobs_schedule_job_unique', unique: true);
        $this->index('fg_job_schedule_jobs', ['project_id', 'schedule_id'], 'fg_job_schedule_jobs_project_schedule_index');
        $this->index('fg_job_schedule_jobs', ['project_id', 'job_id'], 'fg_job_schedule_jobs_project_job_index');
        $this->foreign('fg_job_schedule_jobs', ['project_id', 'schedule_id'], 'fg_job_schedules', ['project_id', 'id'], 'cascade');
        $this->foreign('fg_job_schedule_jobs', ['project_id', 'job_id'], 'fg_jobs', ['project_id', 'id'], 'cascade');
    }
};
