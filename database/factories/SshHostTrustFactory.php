<?php

namespace Database\Factories;

use App\Models\Project;
use App\Models\SshHostTrust;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SshHostTrust>
 */
class SshHostTrustFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'remote_host' => $this->faker->unique()->domainName(),
            'remote_port' => 22,
            'detected_key_type' => 'ssh-ed25519',
            'detected_fingerprint' => 'SHA256:'.rtrim(base64_encode(hash('sha256', $this->faker->uuid(), true)), '='),
            'status' => 'pending',
            'last_context' => 'testing',
            'last_seen_at' => now(),
        ];
    }

    public function approved(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'approved',
            'approved_key_type' => $attributes['detected_key_type'],
            'approved_fingerprint' => $attributes['detected_fingerprint'],
            'approved_at' => now(),
            'approved_by' => User::factory(),
        ]);
    }
}
