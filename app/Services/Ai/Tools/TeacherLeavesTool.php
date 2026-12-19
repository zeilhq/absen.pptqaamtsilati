<?php

namespace App\Services\Ai\Tools;

use App\Enums\ToolKind;
use App\Models\TeacherAttendance;
use App\Services\Ai\Contracts\ReadTool;
use App\Support\Period;

final class TeacherLeavesTool implements ReadTool
{
    public function name(): string
    {
        return 'teacher_leaves.list';
    }

    public function description(): string
    {
        return 'Daftar pengajuan izin pengajar (dari Akademik maupun input Supervisor) beserta status ACC (pending/approved/rejected), pengaju, dan catatannya.';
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
                'status' => ['type' => 'string', 'enum' => ['pending', 'approved', 'rejected', 'all']],
                'period' => ['type' => 'string', 'enum' => ['monthly', 'yearly']],
                'month' => ['type' => 'integer'],
                'year' => ['type' => 'integer'],
                'teacher_id' => ['type' => 'integer', 'description' => 'Opsional, filter pengajar tertentu.'],
            ],
            'required' => [],
        ];
    }

    public function run(array $args): array
    {
        $now = now();
        $period = ($args['period'] ?? 'monthly') === 'yearly'
            ? Period::year((int) ($args['year'] ?? $now->year))
            : Period::month((int) ($args['month'] ?? $now->month), (int) ($args['year'] ?? $now->year));

        $query = TeacherAttendance::query()
            ->with(['teacher', 'schedule', 'inputter', 'approver'])
            ->whereBetween('attendance_date', [$period->startBound(), $period->endBound()])
            ->orderByDesc('attendance_date');

        if (($args['status'] ?? 'all') !== 'all') {
            $query->where('approval_status', $args['status']);
        }

        if (isset($args['teacher_id'])) {
            $query->where('teacher_id', (int) $args['teacher_id']);
        }

        return [
            'period' => $period->label(),
            'leaves' => $query->limit(50)->get()->map(fn (TeacherAttendance $a): array => [
                'id' => $a->id,
                'teacher_id' => $a->teacher_id,
                'teacher_name' => $a->teacher?->name,
                'date' => $a->attendance_date?->toDateString(),
                'time' => $a->schedule?->timeRange(),
                'status' => $a->status->value,
                'approval_status' => $a->approval_status->value,
                'approval_label' => $a->approval_status->label(),
                'reason' => $a->reason,
                'input_by' => $a->inputter?->name,
                'approved_by' => $a->approver?->name,
                'approval_notes' => $a->approval_notes,
            ])->all(),
        ];
    }
}
