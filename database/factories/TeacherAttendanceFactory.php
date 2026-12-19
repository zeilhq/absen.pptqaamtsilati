<?php

namespace Database\Factories;

use App\Enums\ApprovalStatus;
use App\Enums\AttendanceSource;
use App\Enums\AttendanceStatus;
use App\Models\TeacherAttendance;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TeacherAttendance>
 */
class TeacherAttendanceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'teacher_id' => User::factory()->pengajar(),
            'kbm_schedule_id' => null,
            'attendance_date' => now()->toDateString(),
            'status' => AttendanceStatus::Hadir,
            'reason' => null,
            'source' => AttendanceSource::SupervisorInput,
            'approval_status' => ApprovalStatus::Approved,
            'input_by' => User::factory()->supervisor(),
            'approved_by' => null,
            'approval_notes' => null,
        ];
    }

    public function academicRequest(): static
    {
        return $this->state(fn (): array => [
            'status' => AttendanceStatus::Izin,
            'reason' => 'Keperluan keluarga.',
            'source' => AttendanceSource::AcademicRequest,
            'approval_status' => ApprovalStatus::Pending,
            'approved_by' => null,
        ]);
    }
}
