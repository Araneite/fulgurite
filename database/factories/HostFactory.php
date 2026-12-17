<?php

namespace Database\Factories;

use App\Enums\Secret\SecretRefUsage;
use App\Models\Project;
use App\Models\SecretReference;
use App\Models\SshKey;
use App\Models\User;
use App\Models\Host;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Host>
 */
class HostFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name'=> $this->faker->name(),
            'description'=> $this->faker->text(),
            'hostname'=> $this->faker->randomElement([
                $this->faker->ipv4(),
                $this->faker->randomElement(['webserver-01', 'webserver-01', 'webdev-01', 'prd-docker-01', 'prd-docker-02', 'pve-01', 'pve-02'])
            ]),
            'port'=> $this->faker->randomElement([22, 2222, 8022]),
            'user'=> $this->faker->randomElement(['root', 'admin', 'www-data', 'docker', 'user']),
            'ssh_key_id'=> SshKey::factory(),
            'sudo_pass_ref'=> SecretReference::factory()->state(['usage' => SecretRefUsage::sudoPassword]),
            'project_id'=> Project::factory(),
            'created_by'=> User::factory(),
            'created_at'=> $this->faker->dateTimeBetween('-1 years', 'now'),
        ];
    }
}
