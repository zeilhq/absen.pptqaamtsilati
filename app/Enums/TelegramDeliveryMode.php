<?php

namespace App\Enums;

enum TelegramDeliveryMode: string
{
    case Realtime = 'realtime';
    case Digest = 'digest';
    case DigestSummary = 'digest_summary';

    public function label(): string
    {
        return match ($this) {
            self::Realtime => 'Real-time',
            self::Digest => 'Ringkasan Berkala',
            self::DigestSummary => 'Ringkasan Terkirim',
        };
    }
}
