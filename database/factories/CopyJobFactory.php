<?php

namespace Database\Factories;

use App\Models\CopyJob;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CopyJob>
 */
class CopyJobFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name'=> $this->faker->slug(2),
            'description'=> $this->faker->text(),
            'dest_path'=> $this->faker->randomElement(['/mn/backups', '/saves', '/home/bckps']),
            'schedule_enabled'=> $this->faker->boolean(),
            'notification_policy'=> [],
            'retry_policy'=> [],
            'repo_src_id'=> $this->faker->numberBetween(1, 2),
            'job_id'=> $this->faker->numberBetween(1, 2),
            'host_id'=> $this->faker->numberBetween(1, 3),
            'repo_src_password_ref'=> 2,
            'repo_dest_password_ref'=> 2,
            'src_ssh_key_ref'=> 2,
            'dest_ssh_key_ref'=> 5,
            'created_at'=> $this->faker->dateTimeBetween('-1 years', 'now'),
            'created_by'=> $this->faker->numberBetween(1, 3),
        ];
    }
}
