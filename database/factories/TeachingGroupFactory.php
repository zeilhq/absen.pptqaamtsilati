<?php

namespace Database\Factories;

use App\Models\AcademicGroup;
use App\Models\TeachingGroup;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TeachingGroup>
 */
class TeachingGroupFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Halaqah '.fake()->unique()->numerify('##'),
            'academic_group_id' => AcademicGroup::factory(),
            'teacher_id' => User::factory()->pengajar(),
        ];
    }
}
