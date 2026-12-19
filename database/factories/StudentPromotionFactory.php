<?php

namespace Database\Factories;

use App\Models\AcademicGroup;
use App\Models\Student;
use App\Models\StudentPromotion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StudentPromotion>
 */
class StudentPromotionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'student_id' => Student::factory(),
            'from_academic_group_id' => AcademicGroup::factory(),
            'to_academic_group_id' => AcademicGroup::factory(),
            'year' => (int) now()->year,
            'status' => 'draft',
            'checklist' => [],
        ];
    }
}
