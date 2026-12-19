<?php

namespace App\Enums;

enum WaEventType: string
{
    case TeacherLeaveRequested = 'teacher_leave_requested';
    case StudentAlfa = 'student_alfa';
    case KbmUnrecorded = 'kbm_unrecorded';

    public function label(): string
    {
        return match ($this) {
            self::TeacherLeaveRequested => 'Pengajuan Izin Pengajar',
            self::StudentAlfa => 'Santri Alfa',
            self::KbmUnrecorded => 'KBM Belum Diabsen',
        };
    }
}
