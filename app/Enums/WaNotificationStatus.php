<?php

namespace App\Enums;

enum WaNotificationStatus: string
{
    case Pending = 'pending';
    case Sent = 'sent';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Antrean',
            self::Sent => 'Terkirim',
            self::Failed => 'Gagal',
        };
    }
}
