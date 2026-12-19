<?php

namespace App\Services;

use App\Enums\ApprovalStatus;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Support\Period;
use Carbon\CarbonImmutable;

final class StudentReportBuilder
{
    public function __construct(private AttendanceStatistics $stats) {}

    /**
     * @return array<string, mixed>
     */
    public function build(Student $student, Period $period): array
    {
        $student->load(['teachingGroups.teacher', 'teachingGroups.academicGroup']);

        $stats = $this->stats->students([$student->id], $period);

        $notes = StudentAttendance::query()
            ->with(['teachingGroup', 'schedule'])
            ->where('student_id', $student->id)
            ->whereBetween('attendance_date', [$period->startBound(), $period->endBound()])
            ->orderByDesc('attendance_date')
            ->orderByDesc('id')
            ->get();

        $rows = $notes->map(fn (StudentAttendance $attendance): array => [
            'date' => $attendance->attendance_date?->toDateString(),
            'date_label' => $attendance->attendance_date
                ? CarbonImmutable::parse($attendance->attendance_date->toDateString())->locale('id')->translatedFormat('j M Y')
                : '-',
            'day_label' => $attendance->attendance_date
                ? CarbonImmutable::parse($attendance->attendance_date->toDateString())->locale('id')->translatedFormat('l')
                : '-',
            'time' => $attendance->schedule?->timeRange() ?? '-',
            'group' => $attendance->teachingGroup?->name ?? '-',
            'status' => $attendance->status->value,
            'notes' => $attendance->notes,
        ])->all();

        $primaryGroup = $student->teachingGroups->first();

        return [
            'student' => [
                'nis' => $student->nis,
                'name' => $student->name,
                'status' => $student->status->label(),
                'groups' => $student->teachingGroups->map(fn ($group): array => [
                    'name' => $group->name,
                    'teacher' => $group->teacher?->name ?? '-',
                    'academic_group' => $group->academicGroup?->name ?? '-',
                ])->values()->all(),
                'primary_group' => $primaryGroup?->name ?? '-',
                'primary_teacher' => $primaryGroup?->teacher?->name ?? '-',
            ],
            'period' => [
                'mode' => $period->mode,
                'label' => $period->label(),
                'year' => $period->year,
                'start' => $period->start()->toDateString(),
                'end' => $period->end()->toDateString(),
            ],
            'summary' => $stats['summary'],
            'trend' => $stats['trend'],
            'monthly' => $period->isYearly()
                ? $this->stats->monthlyBreakdownForStudent($student->id, $period->year)
                : [],
            'rows_monthly' => $period->isYearly() ? [] : $rows,
            'notes' => array_slice($rows, 0, 200),
            'generated_at' => now()->locale('id')->translatedFormat('j F Y H:i').' WIB',
            'approval_note' => ApprovalStatus::Approved->label(),
        ];
    }
}
