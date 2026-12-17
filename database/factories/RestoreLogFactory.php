<?php

namespace Database\Factories;

use App\Enums\Log\RestoreLogDestinationTypes;
use App\Enums\Log\RestoreLogOverwritePolicy;
use App\Enums\Log\RestoreLogStatus;
use App\Enums\Log\RestoreLogTypes;
use App\Models\RestoreLog;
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
            'type'=> $this->faker->randomElement(RestoreLogTypes::values()),
            'status'=> $this->faker->randomElement(RestoreLogStatus::values()),
            'reason'=> $this->faker->realText(),
            'snapshot_id'=> $this->faker->uuid(),
            'snapshot_host'=> $this->faker->randomElement(['192.168.35.153', 'web-01', '162.45.25.120']),
            'snapshot_path'=> '/mnt/restore/',
            'target_path'=> '/var/www/html/',
            'destination_type'=> $this->faker->randomElement(['local', 'download']),
            'overwrite_policy'=> $this->faker->randomElement(RestoreLogOverwritePolicy::values()),
            'include_deleted'=> $this->faker->boolean(),
            'repo_id'=> 7,
            'project_id'=> 3,
        ];
    }
}
