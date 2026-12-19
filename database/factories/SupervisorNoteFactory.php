<?php

namespace Database\Factories;

use App\Models\SupervisorNote;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SupervisorNote>
 */
class SupervisorNoteFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'author_id' => User::factory()->supervisor(),
            'note_date' => now()->toDateString(),
            'title' => fake()->sentence(3),
            'content' => fake()->paragraph(),
        ];
    }
}
