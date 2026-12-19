<?php

namespace Database\Factories;

use App\Models\AcademicGroup;
use App\Models\Student;
use App\Models\StudentTest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StudentTest>
 */
class StudentTestFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'student_id' => Student::factory(),
            'academic_group_id' => AcademicGroup::factory(),
            'academic_level_id' => null,
            'teaching_group_id' => null,
            'test_name' => 'Tes Baca',
            'stage' => null,
            'score' => '85',
            'result' => 'lulus',
            'attempt_number' => 1,
            'notes' => null,
            'test_date' => now()->toDateString(),
        ];
    }
}
