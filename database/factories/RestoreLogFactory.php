<?php

namespace Database\Factories;

use App\Enums\Log\RestoreLogDestinationTypes;
use App\Enums\Log\RestoreLogOverwritePolicy;
use App\Enums\Log\RestoreLogStatus;
use App\Enums\Log\RestoreLogTypes;
use App\Models\Host;
use App\Models\Repository;
use App\Models\RestoreLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RestoreLog>
 */
class RestoreLogFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type'=> RestoreLogTypes::full,
            'status'=> RestoreLogStatus::pending,
            'reason'=> $this->faker->realText(),
            'snapshot_id'=> hash('sha256', $this->faker->uuid()),
            'snapshot_host'=> $this->faker->randomElement(['192.168.35.153', 'web-01', '162.45.25.120']),
            'snapshot_path'=> '/mnt/restore/',
            'target_path'=> '/var/www/html/',
            'destination_type'=> RestoreLogDestinationTypes::local,
            'overwrite_policy'=> $this->faker->randomElement(RestoreLogOverwritePolicy::values()),
            'include_deleted'=> $this->faker->boolean(),
            'repo_id'=> Repository::factory(),
            'project_id'=> fn (array $attributes) => Repository::query()->findOrFail($attributes['repo_id'])->project_id,
            'restored_by'=> User::factory(),
        ];
    }

    public function remote(): static
    {
        return $this->state([
            'destination_type' => RestoreLogDestinationTypes::remote,
            'host_id' => fn (array $attributes) => Host::factory()->create(['project_id' => $attributes['project_id']])->getKey(),
        ]);
    }
}
