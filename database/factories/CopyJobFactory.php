<?php

namespace Database\Factories;

use App\Enums\Secret\SecretRefUsage;
use App\Models\Host;
use App\Models\Repository;
use App\Models\SecretReference;
use App\Models\SshKey;
use App\Models\User;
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
            'repo_src_id'=> Repository::factory(),
            'host_id'=> fn (array $attributes) => Host::factory()->create([
                'project_id' => Repository::query()->findOrFail($attributes['repo_src_id'])->project_id,
            ])->getKey(),
            'repo_src_password_ref'=> fn (array $attributes) => SecretReference::factory()->create([
                'usage' => SecretRefUsage::repositoryPassword,
                'owner_type' => Repository::class,
                'owner_id' => $attributes['repo_src_id'],
                'created_by' => Repository::query()->findOrFail($attributes['repo_src_id'])->created_by,
            ])->getKey(),
            'repo_dest_password_ref'=> SecretReference::factory()->state(['usage' => SecretRefUsage::repositoryPassword]),
            'src_ssh_key_ref'=> SshKey::factory(),
            'dest_ssh_key_ref'=> fn (array $attributes) => Host::query()->findOrFail($attributes['host_id'])->ssh_key_id,
            'created_at'=> $this->faker->dateTimeBetween('-1 years', 'now'),
            'created_by'=> User::factory(),
        ];
    }
}
