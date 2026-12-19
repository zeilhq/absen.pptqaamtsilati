<?php

namespace App\Actions;

use App\Enums\DayOfWeek;
use App\Models\KbmSchedule;
use App\Models\StudentAttendance;
use App\Models\User;
use App\Services\Telegram\TelegramNotifier;
use DomainException;

final class DeleteScheduleAction
{
    public function __construct(private TelegramNotifier $telegram) {}

    public function handle(KbmSchedule $schedule, User $actor): void
    {
        if (StudentAttendance::query()->where('kbm_schedule_id', $schedule->id)->exists()) {
            throw new DomainException('Jadwal sudah memiliki riwayat absensi sehingga tidak dapat dihapus.');
        }

        $schedule->loadMissing(['teacher', 'academicGroup']);
        $day = DayOfWeek::tryFrom($schedule->day_of_week)?->label() ?? '-';
        $academic = $schedule->academicGroup?->name ?? 'Tanpa akademik';
        $kind = $schedule->is_custom ? ' khusus '.($schedule->teacher?->name ?? 'pengajar') : '';
        $line = "Jadwal KBM {$academic}{$kind} dihapus: {$day}, ".$schedule->timeRange().' WIB';

        $schedule->delete();

        $this->telegram->scheduleChanged($schedule->id.':delete:'.substr(sha1($line), 0, 10), $line, $actor);
    }
}
