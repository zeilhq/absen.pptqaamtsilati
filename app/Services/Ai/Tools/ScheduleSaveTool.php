<?php

namespace App\Services\Ai\Tools;

use App\Actions\SaveScheduleAction;
use App\Enums\DayOfWeek;
use App\Enums\ToolKind;
use App\Models\AcademicGroup;
use App\Models\KbmSchedule;
use App\Models\TeachingGroup;
use App\Models\User;
use App\Services\Ai\ActionProposal;
use App\Services\Ai\ActionResult;
use App\Services\Ai\Contracts\WriteTool;
use DomainException;

final class ScheduleSaveTool implements WriteTool
{
    public function __construct(private SaveScheduleAction $action) {}

    public function name(): string
    {
        return 'schedule.save';
    }

    public function description(): string
    {
        return 'Usulkan tambah/ubah jadwal jam KBM untuk akademik tertentu. academic_group_id wajib diisi; teacher_id opsional untuk pengajar tertentu di akademik tersebut (menggantikan jadwal akademik pada hari itu). Tool ini hanya mengusulkan; perubahan dieksekusi setelah Admin menekan Konfirmasi.';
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
                'schedule_id' => ['type' => 'integer', 'description' => 'Isi bila mengubah jadwal yang sudah ada.'],
                'academic_group_id' => ['type' => 'integer', 'description' => 'Akademik pemilik jadwal (wajib).'],
                'teacher_id' => ['type' => 'integer', 'description' => 'Opsional; kosongkan untuk semua pengajar akademik.'],
                'teaching_group_id' => ['type' => 'integer', 'description' => 'Opsional, kaitkan dengan kelompok pengajar di akademik tersebut.'],
                'day_of_week' => ['type' => 'integer', 'description' => '1=Senin ... 7=Minggu.'],
                'start_time' => ['type' => 'string', 'description' => 'Format HH:MM, contoh 08:00.'],
                'end_time' => ['type' => 'string', 'description' => 'Format HH:MM, contoh 09:30.'],
            ],
            'required' => ['academic_group_id', 'day_of_week', 'start_time', 'end_time'],
        ];
    }

    public function propose(array $args): ActionProposal
    {
        $start = $args['start_time'] ?? '';
        $end = $args['end_time'] ?? '';

        if (preg_match('/^\d{2}:\d{2}$/', $start) !== 1 || preg_match('/^\d{2}:\d{2}$/', $end) !== 1) {
            throw new DomainException('Format jam harus HH:MM, contoh 08:00.');
        }

        if ($start >= $end) {
            throw new DomainException('Jam selesai harus setelah jam mulai.');
        }

        $day = DayOfWeek::tryFrom((int) ($args['day_of_week'] ?? 0));

        if (! $day) {
            throw new DomainException('Hari tidak valid (1=Senin ... 7=Minggu).');
        }

        if (! isset($args['academic_group_id']) || (int) $args['academic_group_id'] <= 0) {
            throw new DomainException('Akademik (academic_group_id) wajib diisi untuk jadwal KBM.');
        }

        $academic = AcademicGroup::query()->find((int) $args['academic_group_id']);

        if (! $academic) {
            throw new DomainException("Akademik dengan ID {$args['academic_group_id']} tidak ditemukan.");
        }

        $teacher = null;
        if (isset($args['teacher_id'])) {
            $teacher = User::query()->where('role', 'pengajar')->find((int) $args['teacher_id']);

            if (! $teacher) {
                throw new DomainException("Pengajar dengan ID {$args['teacher_id']} tidak ditemukan.");
            }
        }

        $group = null;
        if (isset($args['teaching_group_id'])) {
            $group = TeachingGroup::query()->find((int) $args['teaching_group_id']);

            if (! $group) {
                throw new DomainException("Kelompok pengajar dengan ID {$args['teaching_group_id']} tidak ditemukan.");
            }

            if ($group->academic_group_id !== $academic->id) {
                throw new DomainException('Kelompok pengajar tidak sesuai dengan akademik yang dipilih.');
            }
        }

        $existing = null;
        if (isset($args['schedule_id'])) {
            $existing = KbmSchedule::query()->with(['academicGroup', 'teacher'])->find((int) $args['schedule_id']);

            if (! $existing) {
                throw new DomainException("Jadwal dengan ID {$args['schedule_id']} tidak ditemukan.");
            }
        }

        $normalized = [
            'schedule_id' => $existing?->id,
            'teacher_id' => $teacher?->id,
            'teaching_group_id' => $group?->id,
            'academic_group_id' => $academic->id,
            'day_of_week' => $day->value,
            'start_time' => $start,
            'end_time' => $end,
        ];

        $audience = $teacher ? "pengajar {$teacher->name}" : 'semua pengajar';
        $summary = ($existing ? "Ubah jadwal #{$existing->id}" : 'Tambah jadwal')." KBM {$academic->name} ({$audience}): {$day->label()}, {$start}–{$end} WIB";

        if ($existing) {
            $oldDay = DayOfWeek::tryFrom($existing->day_of_week)?->label() ?? '-';
            $oldAcademic = $existing->academicGroup?->name ?? 'Tanpa akademik';
            $summary .= " (sebelumnya: {$oldAcademic}, {$oldDay}, ".$existing->timeRange().' WIB)';
        }

        if ($group) {
            $summary .= " · Kelompok: {$group->name}";
        }

        $preview = [
            'before' => $existing ? [
                'Akademik' => $existing->academicGroup?->name ?? 'Tanpa akademik',
                'Pengajar' => $existing->teacher?->name ?? 'Semua pengajar',
                'Hari' => DayOfWeek::tryFrom($existing->day_of_week)?->label() ?? '-',
                'Jam' => $existing->timeRange().' WIB',
            ] : [],
            'after' => [
                'Akademik' => $academic->name,
                'Pengajar' => $teacher?->name ?? 'Semua pengajar',
                'Hari' => $day->label(),
                'Jam' => "{$start}–{$end} WIB",
                ...($group ? ['Kelompok' => $group->name] : []),
            ],
        ];

        return new ActionProposal($summary, $normalized, $preview);
    }

    public function execute(array $args, User $admin): ActionResult
    {
        $schedule = isset($args['schedule_id'])
            ? KbmSchedule::query()->find((int) $args['schedule_id'])
            : null;

        $before = $schedule
            ? [
                'academic_group_id' => $schedule->academic_group_id,
                'teacher_id' => $schedule->teacher_id,
                'teaching_group_id' => $schedule->teaching_group_id,
                'day_of_week' => $schedule->day_of_week,
                'start_time' => substr($schedule->start_time, 0, 5),
                'end_time' => substr($schedule->end_time, 0, 5),
            ]
            : [];

        $saved = $this->action->handle($schedule, [
            'teacher_id' => $args['teacher_id'] ?? null,
            'teaching_group_id' => $args['teaching_group_id'] ?? null,
            'academic_group_id' => $args['academic_group_id'] ?? null,
            'day_of_week' => $args['day_of_week'],
            'start_time' => $args['start_time'],
            'end_time' => $args['end_time'],
        ], $admin);

        $after = [
            'id' => $saved->id,
            'academic_group_id' => $saved->academic_group_id,
            'teacher_id' => $saved->teacher_id,
            'teaching_group_id' => $saved->teaching_group_id,
            'day_of_week' => $saved->day_of_week,
            'start_time' => substr($saved->start_time, 0, 5),
            'end_time' => substr($saved->end_time, 0, 5),
        ];

        return new ActionResult("Jadwal #{$saved->id} berhasil disimpan.", $before, $after);
    }
}
