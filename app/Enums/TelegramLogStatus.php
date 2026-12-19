<?php

namespace App\Enums;

enum TelegramLogStatus: string
{
    case Pending = 'pending';
    case Sent = 'sent';
    case Failed = 'failed';
    case Batched = 'batched';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Antrean',
            self::Sent => 'Terkirim',
            self::Failed => 'Gagal',
            self::Batched => 'Termasuk Ringkasan',
        };
    }
}
