<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Supervisor = 'supervisor';
    case Akademik = 'akademik';
    case Pengajar = 'pengajar';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Supervisor => 'Supervisor',
            self::Akademik => 'Akademik',
            self::Pengajar => 'Pengajar',
        };
    }

    public function dashboardRoute(): string
    {
        return match ($this) {
            self::Admin => 'admin.dashboard',
            self::Supervisor => 'supervisor.dashboard',
            self::Akademik => 'akademik.dashboard',
            self::Pengajar => 'pengajar.dashboard',
        };
    }
}
