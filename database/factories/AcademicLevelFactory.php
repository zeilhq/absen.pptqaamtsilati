<?php

namespace Database\Factories;

use App\Models\AcademicGroup;
use App\Models\AcademicLevel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AcademicLevel>
 */
class AcademicLevelFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'academic_group_id' => AcademicGroup::factory(),
            'name' => 'Level '.fake()->unique()->numberBetween(1, 99),
            'order' => 1,
        ];
    }
}
