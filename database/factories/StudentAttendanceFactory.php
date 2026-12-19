<?php

namespace Database\Factories;

use App\Enums\AttendanceStatus;
use App\Models\KbmSchedule;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\TeachingGroup;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StudentAttendance>
 */
class StudentAttendanceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'student_id' => Student::factory(),
            'teaching_group_id' => TeachingGroup::factory(),
            'kbm_schedule_id' => KbmSchedule::factory(),
            'recorded_by' => User::factory()->pengajar(),
            'attendance_date' => now()->toDateString(),
            'status' => AttendanceStatus::Hadir,
            'notes' => 'Pembelajaran berjalan lancar.',
        ];
    }
}
