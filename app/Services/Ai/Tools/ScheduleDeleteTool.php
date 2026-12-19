<?php

namespace App\Services\Ai\Tools;

use App\Actions\DeleteScheduleAction;
use App\Enums\DayOfWeek;
use App\Enums\ToolKind;
use App\Models\KbmSchedule;
use App\Models\StudentAttendance;
use App\Models\User;
use App\Services\Ai\ActionProposal;
use App\Services\Ai\ActionResult;
use App\Services\Ai\Contracts\WriteTool;
use DomainException;

final class ScheduleDeleteTool implements WriteTool
{
    public function __construct(private DeleteScheduleAction $action) {}

    public function name(): string
    {
        return 'schedule.delete';
    }

    public function description(): string
    {
        return 'Usulkan penghapusan jadwal jam KBM akademik yang belum memiliki riwayat absensi. Hanya usulan; eksekusi setelah konfirmasi Admin.';
    }

    public function kind(): ToolKind
    {
        return ToolKind::Write;
    }

    public function parameters(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'schedule_id' => ['type' => 'integer'],
            ],
            'required' => ['schedule_id'],
        ];
    }

    public function propose(array $args): ActionProposal
    {
        $schedule = KbmSchedule::query()->with(['teacher', 'academicGroup'])->find((int) ($args['schedule_id'] ?? 0));

        if (! $schedule) {
            throw new DomainException("Jadwal dengan ID {$args['schedule_id']} tidak ditemukan.");
        }

        if (StudentAttendance::query()->where('kbm_schedule_id', $schedule->id)->exists()) {
            throw new DomainException('Jadwal sudah memiliki riwayat absensi sehingga tidak dapat dihapus.');
        }

        $day = DayOfWeek::tryFrom($schedule->day_of_week)?->label() ?? '-';
        $academic = $schedule->academicGroup?->name ?? 'Tanpa akademik';
        $audience = $schedule->teacher ? 'pengajar '.$schedule->teacher->name : 'semua pengajar';
        $summary = "Hapus jadwal #{$schedule->id} KBM {$academic} ({$audience}): {$day}, ".$schedule->timeRange().' WIB';

        $preview = [
            'before' => [
                'Akademik' => $academic,
                'Pengajar' => $schedule->teacher?->name ?? 'Semua pengajar',
                'Hari' => $day,
                'Jam' => $schedule->timeRange().' WIB',
            ],
            'after' => ['Status' => 'Jadwal dihapus'],
        ];

        return new ActionProposal($summary, ['schedule_id' => $schedule->id], $preview);
    }

    public function execute(array $args, User $admin): ActionResult
    {
        $schedule = KbmSchedule::query()->with(['teacher', 'academicGroup'])->find((int) ($args['schedule_id'] ?? 0));

        if (! $schedule) {
            throw new DomainException('Jadwal tidak ditemukan.');
        }

        $day = DayOfWeek::tryFrom($schedule->day_of_week)?->label() ?? '-';
        $before = [
            'id' => $schedule->id,
            'academic_group_id' => $schedule->academic_group_id,
            'teacher_id' => $schedule->teacher_id,
            'teaching_group_id' => $schedule->teaching_group_id,
            'day_of_week' => $schedule->day_of_week,
            'start_time' => substr($schedule->start_time, 0, 5),
            'end_time' => substr($schedule->end_time, 0, 5),
        ];

        $this->action->handle($schedule, $admin);

        return new ActionResult("Jadwal {$day} ".$schedule->timeRange().' WIB berhasil dihapus.', $before, []);
    }
}
