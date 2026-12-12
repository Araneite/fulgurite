<?php

namespace Database\Factories\Logs;

use App\Enums\ActionLog\ActionLogSeverities;
use App\Models\Logs\ActionLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ActionLog>
 */
class ActionLogFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id'=> User::factory(),
            'user_role' => $this->faker->randomElement(['Administrator', 'Backup operator', 'Read only operator', 'Project owner']),
            'severity'=> $this->faker->randomElement(ActionLogSeverities::values()),
            'action'=> $this->faker->randomElement(['move', 'access', 'delete', 'create', 'update', 'restore', 'forceDelete', 'copy']),
            'description'=> $this->faker->sentence(),
            'target_type'=> $this->faker->randomElement(['Host', 'Job', 'Repository', 'Ssh_key', 'Customer', 'Roles', 'Users']),
            'target_id'=> $this->faker->numberBetween(1, 10),
            'ip_address'=> $this->faker->ipv4(),
            'user_agent'=> $this->faker->userAgent(),
            'method'=> $this->faker->randomElement(['GET', 'POST', 'UPDATE', 'DELETE']),
            'archived'=> $this->faker->boolean(),
            'metadata'=> [],
            'created_at'=> now(),
            'updated_at'=> null,
        ];
    }
}
