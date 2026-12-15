<?php

namespace Database\Factories;

use App\Enums\Secrets\SecretRefProvider;
use App\Enums\Secrets\SecretRefUsage;
use App\Models\Host;
use App\Models\Repository;
use App\Models\SecretReference;
use App\Models\SshKey;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SecretReference>
 */
class SecretReferenceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'usage'=> $this->faker->randomElement(SecretRefUsage::class),
            'provider'=> $this->faker->randomElement(SecretRefProvider::class),
            'path_ref'=> $this->faker->randomElement(['development', 'production', 'testing']) . '/' . $this->faker->slug(2),
            'owner_type'=> $this->faker->randomElement([SshKey::class, Repository::class, Host::class]),
            'owner_id'=> $this->faker->numberBetween(1, 2),
            'created_at'=> $this->faker->dateTimeBetween('-1 years', 'now'),
            'created_by'=> $this->faker->numberBetween(2, 4),
        ];
    }
}
