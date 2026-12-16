<?php

namespace Database\Factories;

use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TimeEntry>
 */
class TimeEntryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'date' => now()->startOfDay(),
            'productive_minutes' => fake()->numberBetween(240, 420),
            'idle_minutes' => fake()->numberBetween(30, 120),
            'offline_minutes' => fake()->numberBetween(0, 90),
        ];
    }
}
