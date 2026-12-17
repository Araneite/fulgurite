<?php

namespace Database\Factories;

use App\Enums\Job\JobJobableType;
use App\Models\BackupJob;
use App\Models\CopyJob;
use App\Models\Host;
use App\Models\Project;
use App\Models\Repository;
use App\Models\User;
use App\Models\Job;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Job>
 */
class JobFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => $this->faker->slug(2),
            'enabled' => true,
            'project_id' => Project::factory(),
            'source_host_id' => fn (array $attributes) => Host::factory()->create(['project_id' => $attributes['project_id']])->getKey(),
            'destination_repo_id' => fn (array $attributes) => Repository::factory()->create(['project_id' => $attributes['project_id']])->getKey(),
            'jobable_type' => JobJobableType::backup->value,
            'jobable_id' => BackupJob::factory(),
            'created_by' => User::factory(),
        ];
    }

    public function copy(): static
    {
        return $this->state([
            'destination_repo_id' => null,
            'jobable_type' => JobJobableType::copy->value,
            'jobable_id' => fn (array $attributes) => CopyJob::factory()->create([
                'repo_src_id' => Repository::factory()->create(['project_id' => $attributes['project_id']])->getKey(),
                'host_id' => $attributes['source_host_id'],
            ])->getKey(),
        ]);
    }
}
