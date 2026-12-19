<?php

namespace App\Services\Ai\Tools;

use App\Enums\ToolKind;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Services\Ai\Contracts\ReadTool;
use App\Services\AttendanceStatistics;
use App\Support\Period;

final class StudentSummaryTool implements ReadTool
{
    public function __construct(private AttendanceStatistics $stats) {}

    public function name(): string
    {
        return 'student.summary';
    }

    public function description(): string
    {
        return 'Ringkasan satu santri: identitas, kelompok pengajar & pengajar, rekap kehadiran periode tertentu, dan catatan absensi terbaru. Cari berdasarkan NIS atau potongan nama.';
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
                'query' => ['type' => 'string', 'description' => 'NIS atau potongan nama santri.'],
                'student_id' => ['type' => 'integer', 'description' => 'Opsional bila ID sudah diketahui.'],
                'period' => ['type' => 'string', 'enum' => ['monthly', 'yearly']],
                'month' => ['type' => 'integer'],
                'year' => ['type' => 'integer'],
            ],
            'required' => [],
        ];
    }

    public function run(array $args): array
    {
        $student = null;

        if (isset($args['student_id'])) {
            $student = Student::query()->with(['teachingGroups.teacher', 'teachingGroups.academicGroup'])->find((int) $args['student_id']);
        }

        if (! $student && isset($args['query']) && $args['query'] !== '') {
            $needle = $args['query'];
            $student = Student::query()
                ->with(['teachingGroups.teacher', 'teachingGroups.academicGroup'])
                ->where('nis', $needle)
                ->orWhere('name', 'like', '%'.$needle.'%')
                ->orderByRaw('case when nis = ? then 0 else 1 end', [$needle])
                ->first();
        }

        if (! $student) {
            $matches = Student::query()
                ->when(isset($args['query']), fn ($q) => $q->where('name', 'like', '%'.$args['query'].'%'))
                ->orderBy('name')
                ->limit(5)
                ->get(['id', 'nis', 'name']);

            return [
                'found' => false,
                'message' => 'Santri tidak ditemukan. Gunakan salah satu student_id berikut bila cocok.',
                'candidates' => $matches->map(fn (Student $s): array => ['student_id' => $s->id, 'nis' => $s->nis, 'name' => $s->name])->all(),
            ];
        }

        $now = now();
        $period = ($args['period'] ?? 'monthly') === 'yearly'
            ? Period::year((int) ($args['year'] ?? $now->year))
            : Period::month((int) ($args['month'] ?? $now->month), (int) ($args['year'] ?? $now->year));

        $stats = $this->stats->students([$student->id], $period);

        $notes = StudentAttendance::query()
            ->with(['teachingGroup', 'schedule'])
            ->where('student_id', $student->id)
            ->whereBetween('attendance_date', [$period->startBound(), $period->endBound()])
            ->orderByDesc('attendance_date')
            ->limit(15)
            ->get()
            ->map(fn (StudentAttendance $a): array => [
                'date' => $a->attendance_date?->toDateString(),
                'status' => $a->status->value,
                'teaching_group' => $a->teachingGroup?->name,
                'time' => $a->schedule?->timeRange(),
                'notes' => $a->notes,
            ])->all();

        return [
            'found' => true,
            'student' => [
                'id' => $student->id,
                'nis' => $student->nis,
                'name' => $student->name,
                'status' => $student->status->value,
                'teaching_groups' => $student->teachingGroups->map(fn ($group): array => [
                    'id' => $group->id,
                    'name' => $group->name,
                    'teacher' => $group->teacher?->name,
                    'academic_group' => $group->academicGroup?->name,
                ])->values()->all(),
            ],
            'period' => $period->label(),
            'summary' => $stats['summary'],
            'trend' => $stats['trend'],
            'recent_notes' => $notes,
        ];
    }
}
