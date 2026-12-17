<?php

namespace Database\Factories;

use App\Enums\Job\JobScheduleFrequencyTypes;
use App\Enums\Timezone;
use App\Models\JobSchedule;
use DateTimeZone;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JobSchedule>
 */
class JobScheduleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'frequency_type'=> JobScheduleFrequencyTypes::daily->value,
            'run_hours'=> ["03:10", "15:10"],
            'project_id'=> $this->faker->numberBetween(1, 3),
            'enabled'=> $this->faker->boolean(),
            'timezone'=> $this->faker->randomElement(Timezone::values()),
            'created_at'=> $this->faker->dateTimeBetween('-1 year', 'now'),
        ];
    }
}
