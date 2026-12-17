<?php

namespace Database\Factories;

use App\Models\Project;
use App\Models\User;
use App\Models\RetentionPolicy;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RetentionPolicy>
 */
class RetentionPolicyFactory extends Factory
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
            'description'=> $this->faker->sentence(),
            'keep_last'=> $this->faker->randomElement([3, 7, 14]),
            'keep_daily'=> $this->faker->randomElement([5, 10, 30]),
            'keep_weekly'=> $this->faker->randomElement([1, 2, 3, 4, 5, 6, 7]),
            'keep_monthly'=> $this->faker->randomElement([3, 6, 9, 12]),
            'keep_yearly'=> $this->faker->numberBetween(1, 12),
            'prune'=> $this->faker->boolean(),
            'is_active'=> true,
            'is_system'=> false,
            'project_id'=> Project::factory(),
            'created_at'=> $this->faker->dateTimeBetween('-1 year', 'now'),
            'created_by'=> User::factory()
        ];
    }

    public function system(): static
    {
        return $this->state(['is_system' => true, 'project_id' => null]);
    }
}
