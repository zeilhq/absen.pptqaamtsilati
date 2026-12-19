<?php

namespace App\Services\Ai\Tools;

use App\Enums\DayOfWeek;
use App\Enums\ToolKind;
use App\Models\KbmSchedule;
use App\Services\Ai\Contracts\ReadTool;

final class SchedulesListTool implements ReadTool
{
    public function name(): string
    {
        return 'schedules.list';
    }

    public function description(): string
    {
        return 'Daftar jadwal jam KBM per akademik (jadwal semua pengajar akademik maupun jadwal pengajar tertentu), dikelompokkan per hari.';
    }

    public function kind(): ToolKind
    {
        return ToolKind::Read;
    }

    public function parameters(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'academic_group_id' => ['type' => 'integer', 'description' => 'Opsional, filter jadwal akademik tertentu.'],
                'teacher_id' => ['type' => 'integer', 'description' => 'Opsional, filter jadwal pengajar tertentu.'],
                'day_of_week' => ['type' => 'integer', 'description' => 'Opsional, 1=Senin ... 7=Minggu.'],
            ],
            'required' => [],
        ];
    }

    public function run(array $args): array
    {
        $query = KbmSchedule::query()
            ->with(['teacher', 'academicGroup'])
            ->orderBy('day_of_week')
            ->orderBy('start_time');

        if (isset($args['academic_group_id'])) {
            $query->where('academic_group_id', (int) $args['academic_group_id']);
        }

        if (isset($args['teacher_id'])) {
            $query->where('teacher_id', (int) $args['teacher_id']);
        }

        if (isset($args['day_of_week'])) {
            $query->where('day_of_week', (int) $args['day_of_week']);
        }

        return [
            'schedules' => $query->get()->map(fn (KbmSchedule $schedule): array => [
                'id' => $schedule->id,
                'academic_group_id' => $schedule->academic_group_id,
                'academic' => $schedule->academicGroup?->name,
                'teacher_id' => $schedule->teacher_id,
                'teacher' => $schedule->teacher?->name,
                'day_of_week' => $schedule->day_of_week,
                'day' => DayOfWeek::tryFrom($schedule->day_of_week)?->label() ?? '-',
                'start_time' => substr($schedule->start_time, 0, 5),
                'end_time' => substr($schedule->end_time, 0, 5),
            ])->all(),
        ];
    }
}
