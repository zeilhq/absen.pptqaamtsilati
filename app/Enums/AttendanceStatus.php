<?php

namespace App\Enums;

enum AttendanceStatus: string
{
    case Hadir = 'hadir';
    case Alfa = 'alfa';
    case Izin = 'izin';

    public function label(): string
    {
        return match ($this) {
            self::Hadir => 'Hadir',
            self::Alfa => 'Alfa',
            self::Izin => 'Izin',
        };
    }
}
