<?php

namespace Database\Seeders;

use App\Models\Job;
use App\Models\JobRun;
use App\Models\JobSchedule;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class JobScheduleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (!app()->environment(['local', 'testing'])) {
            return;
        }
        
        JobSchedule::factory()->count(3)->create()->each(function (JobSchedule $schedule): void {
            $job = Job::factory()->create(['project_id' => $schedule->project_id]);
            $schedule->attachJob($job);
            JobRun::factory()->pending()->create([
                'job_id' => $job->getKey(),
                'schedule_id' => $schedule->getKey(),
                'trigger_type' => 'schedule',
                'scheduled_for' => now()->addDay(),
            ]);
        });
    }
}
