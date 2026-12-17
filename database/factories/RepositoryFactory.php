<?php

namespace Database\Factories;

use App\Enums\Log\ActionLogSeverities;
use App\Models\Project;
use App\Models\User;
use App\Models\Repository;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Repository>
 */
class RepositoryFactory extends Factory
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
            'alert_hours'=> $this->faker->numberBetween(6, 72),
            'enabled'=> $this->faker->boolean(),
            'notifications_enabled'=> $this->faker->boolean(),
            'notifications_policies'=> [
                'mail'=> $this->faker->randomElements(ActionLogSeverities::values(), $this->faker->numberBetween(0, 4))
            ],
            'created_by'=> User::factory(),
            'created_at'=> $this->faker->dateTimeBetween('-1 years', 'now'),
            'project_id'=> Project::factory(),
        ];
    }
}
