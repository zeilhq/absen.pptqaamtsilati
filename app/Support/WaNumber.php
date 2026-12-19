<?php

namespace App\Support;

final class WaNumber
{
    /**
     * Normalize an Indonesian phone number to 62xxxxxxxxx.
     */
    public static function normalize(?string $raw): ?string
    {
        if ($raw === null) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $raw) ?? '';

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62'.$digits;
        }

        return $digits;
    }

    public static function isValid(?string $normalized): bool
    {
        return $normalized !== null && preg_match('/^62[0-9]{8,13}$/', $normalized) === 1;
    }
}
