<?php

namespace App\Services\Ai\Tools;

use App\Enums\ToolKind;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\TeachingGroup;
use App\Services\Ai\Contracts\ReadTool;
use App\Support\Period;

final class StudentsAlfaTool implements ReadTool
{
    public function name(): string
    {
        return 'students.alfa';
    }

    public function description(): string
    {
        return 'Daftar santri yang pernah berstatus Alfa beserta jumlah Alfa dan rincian tanggal/catatan pada periode bulanan atau tahunan.';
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
                'period' => ['type' => 'string', 'enum' => ['monthly', 'yearly']],
                'month' => ['type' => 'integer'],
                'year' => ['type' => 'integer'],
                'teaching_group_id' => ['type' => 'integer', 'description' => 'Opsional, filter kelompok pengajar.'],
                'limit' => ['type' => 'integer', 'description' => 'Maksimal baris (default 30, maks 100).'],
            ],
            'required' => ['period'],
        ];
    }

    public function run(array $args): array
    {
        $now = now();
        $period = ($args['period'] ?? 'monthly') === 'yearly'
            ? Period::year((int) ($args['year'] ?? $now->year))
            : Period::month((int) ($args['month'] ?? $now->month), (int) ($args['year'] ?? $now->year));

        $limit = max(1, min(100, (int) ($args['limit'] ?? 30)));

        $query = StudentAttendance::query()
            ->with(['student', 'teachingGroup', 'schedule'])
            ->where('status', 'alfa')
            ->whereBetween('attendance_date', [$period->startBound(), $period->endBound()])
            ->orderByDesc('attendance_date');

        if (isset($args['teaching_group_id'])) {
            $query->where('teaching_group_id', (int) $args['teaching_group_id']);
        }

        $rows = $query->limit($limit)->get();

        $students = $rows->groupBy('student_id')->map(fn ($items) => [
            'student_id' => $items->first()->student_id,
            'nis' => $items->first()->student?->nis,
            'name' => $items->first()->student?->name,
            'alfa_count' => $items->count(),
            'records' => $items->take(5)->map(fn (StudentAttendance $a): array => [
                'date' => $a->attendance_date?->toDateString(),
                'teaching_group' => $a->teachingGroup?->name,
                'time' => $a->schedule?->timeRange(),
                'notes' => $a->notes,
            ])->values()->all(),
        ])->values()->all();

        return [
            'period' => $period->label(),
            'total_alfa_records' => $rows->count(),
            'students' => $students,
            'teaching_groups' => isset($args['teaching_group_id'])
                ? TeachingGroup::query()->whereKey((int) $args['teaching_group_id'])->pluck('name')->all()
                : [],
            'students_total_in_scope' => Student::query()->count(),
        ];
    }
}
