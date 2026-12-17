<?php

namespace Database\Factories;

use App\Enums\Secret\SecretRefProvider;
use App\Enums\Secret\SecretRefUsage;
use App\Models\SecretReference;
use App\Models\User;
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
            'usage'=> SecretRefUsage::privateKey,
            'provider'=> SecretRefProvider::local,
            'path_ref'=> 'testing/' . $this->faker->uuid(),
            'owner_type'=> User::class,
            'owner_id'=> User::factory(),
            'created_at'=> $this->faker->dateTimeBetween('-1 years', 'now'),
            'created_by'=> fn (array $attributes) => $attributes['owner_id'],
        ];
    }
}
