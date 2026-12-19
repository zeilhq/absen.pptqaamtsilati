<?php

namespace App\Support;

use App\Models\KbmSchedule;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

final class Fmt
{
    public static function date(CarbonInterface|string $date): string
    {
        $carbon = $date instanceof CarbonInterface ? $date : CarbonImmutable::parse($date);

        return $carbon->locale('id')->translatedFormat('l, j F Y');
    }

    public static function shortDate(CarbonInterface|string $date): string
    {
        $carbon = $date instanceof CarbonInterface ? $date : CarbonImmutable::parse($date);

        return $carbon->locale('id')->translatedFormat('j M Y');
    }

    public static function time(string $time): string
    {
        return substr($time, 0, 5);
    }

    public static function schedule(CarbonInterface|string $date, ?KbmSchedule $schedule): string
    {
        $text = self::date($date);

        if ($schedule) {
            $text .= ' · '.self::time($schedule->start_time).'–'.self::time($schedule->end_time).' WIB';
        }

        return $text;
    }
}
