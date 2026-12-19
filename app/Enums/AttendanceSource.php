<?php

namespace App\Enums;

enum AttendanceSource: string
{
    case SupervisorInput = 'supervisor_input';
    case AcademicRequest = 'academic_request';

    public function label(): string
    {
        return match ($this) {
            self::SupervisorInput => 'Input Supervisor',
            self::AcademicRequest => 'Pengajuan Akademik',
        };
    }
}
