<?php

namespace Database\Factories;

use App\Enums\Job\JobRunStatus;
use App\Enums\Job\JobRunTriggerTypes;
use App\Models\Job;
use App\Models\JobRun;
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
        $startedAt = now()->subMinutes(10)->toImmutable();

        return [
            'trigger_type' => JobRunTriggerTypes::manual,
            'status' => JobRunStatus::success,
            'scheduled_for' => null,
            'started_at' => $startedAt,
            'completed_at' => $startedAt->addMinutes(5),
            'attempts' => 1,
            'exit_code' => 0,
            'summary' => $this->faker->sentence(),
            'details_json' => ['files_changed' => $this->faker->numberBetween(1, 100)],
            'job_id' => Job::factory(),
            'created_at' => $startedAt,
            'snapshot_repo_id' => fn (array $attributes) => Job::query()->findOrFail($attributes['job_id'])->destination_repo_id,
            'snapshot_id' => fn (array $attributes) => $attributes['snapshot_repo_id'] === null
                ? null
                : hash('sha256', $this->faker->uuid()),
        ];
    }

    public function pending(): static
    {
        return $this->state([
            'status' => JobRunStatus::pending,
            'started_at' => null,
            'completed_at' => null,
            'attempts' => 0,
            'exit_code' => null,
            'summary' => null,
            'details_json' => null,
            'created_at' => now(),
            'snapshot_repo_id' => null,
            'snapshot_id' => null,
        ]);
    }
}
