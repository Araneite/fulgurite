<?php

namespace Database\Factories;

use App\Models\BackupJob;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BackupJob>
 */
class BackupJobFactory extends Factory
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
            'source_paths'=> $this->faker->randomElements([
                ['/var/www', '/home/user01', '/home/user02', '/etc/nginx/sites-available'],
                $this->faker->numberBetween(1, 3)
            ]),
            'tags'=> $this->faker->randomElements(['web', 'prod', 'dev', 'app', 'network', 'config'], $this->faker->numberBetween(0, 4)),
            'excludes'=> $this->faker->randomElements([
                ['.ssh', 'secrets', 'uploads', 'cache'],
                $this->faker->numberBetween(0, 2)
            ]),
            'hostname_override'=> null,
            'remote_repo_path'=> $this->faker->randomElement(['/backups', '/saves', '/mnt/backups']),
            'retention_enabled'=> $this->faker->boolean(),
            'retention_override_json'=> [],
            'schedule_enabled'=> $this->faker->boolean(),
            'notification_policy'=> [],
            'retry_policy'=> [],
            'created_at'=> $this->faker->dateTimeBetween('-1 years', 'now'),
            'created_by'=> $this->faker->numberBetween(1, 5)
        ];
    }
}
