<?php

namespace Database\Factories;

use App\Enums\Jobs\JobJobableType;
use App\Models\Job;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Job>
 */
class JobFactory extends Factory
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
            'enabled'=> $this->faker->boolean(),
            'jobable_type'=> $this->faker->randomElement(JobJobableType::values()),
            'jobable_id'=> $this->faker->numberBetween(1, 3),
            'created_by'=> $this->faker->numberBetween(2, 5),
            'created_at'=> $this->faker->dateTimeBetween('-1 years', 'now'),
            'project_id'=> $this->faker->numberBetween(1, 3),
            'source_host_id'=> $this->faker->numberBetween(1, 3),
            'destination_host_id'=> $this->faker->numberBetween(4, 5),
        ];
    }
}
