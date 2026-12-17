<?php

namespace Database\Factories;

use App\Enums\Job\JobRunStatus;
use App\Enums\Job\JobRunTriggerTypes;
use App\Models\JobRun;
use DateInterval;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JobRun>
 */
class JobRunFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $started_at = $this->faker->dateTimeBetween('now', '+1 week');
        return [
            'trigger_type'=> $this->faker->randomElement(JobRunTriggerTypes::values()),
            'status'=> $this->faker->randomElement(JobRunStatus::values()),
            'scheduled_for'=> $this->faker->dateTimeBetween('now', '+1 years'),
            'started_at'=> $started_at,
            'completed_at'=> $started_at->add(new DateInterval('PT5M')),
            'attempts'=> $this->faker->numberBetween(0, 5),
            'exit_code'=> $this->faker->numberBetween(0, 20),
            'summary'=> $this->faker->sentence(),
            'details_json'=> "{}",
            'job_id'=> $this->faker->numberBetween(1, 3),
            'created_at'=> $this->faker->dateTimeBetween('-1 years', 'now'),
            //'schedule_id'=> $this->faker->numberBetween(1, 5),
            'snapshot_id'=> $this->faker->uuid()
        ];
    }
}
