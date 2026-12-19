<?php

namespace Database\Factories;

use App\Models\AcademicGroup;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AcademicGroup>
 */
class AcademicGroupFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Kelompok '.fake()->unique()->word(),
            'description' => fake()->sentence(),
        ];
    }
}
