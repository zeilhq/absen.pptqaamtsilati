<?php

namespace App\Services;

use App\Enums\ApprovalStatus;
use App\Enums\AttendanceSource;
use App\Models\AcademicGroup;
use App\Models\KbmHoliday;
use App\Models\KbmSchedule;
use App\Models\StudentAttendance;
use App\Models\StudentPromotion;
use App\Models\StudentTest;
use App\Models\TeacherAttendance;
use App\Models\TeachingGroup;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

final class RecapReportBuilder
{
    public const TYPES = [
        'santri' => 'Laporan per Santri',
        'kelompok' => 'Laporan per Kelompok',
        'akademik' => 'Laporan per Akademik',
        'pengajar' => 'Laporan per Pengajar',
        'alfa' => 'Sering Alfa (min. 3x)',
    ];

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function build(array $filters): array
    {
        $type = (string) ($filters['type'] ?? 'santri');
        $start = CarbonImmutable::parse($filters['start_date'] ?? now()->startOfMonth()->toDateString())->startOfDay();
        $end = CarbonImmutable::parse($filters['end_date'] ?? now()->toDateString())->endOfDay();

        if ($start->gt($end)) {
            [$start, $end] = [$end->startOfDay(), $start->endOfDay()];
        }

        $startDate = $start->toDateString();
        $endDate = $end->toDateString();

        $studentQuery = StudentAttendance::query()
            ->whereBetween('student_attendances.attendance_date', [$startDate, $endDate]);

        if (! empty($filters['student_id'])) {
            $studentQuery->where('student_attendances.student_id', (int) $filters['student_id']);
        }

        $attendanceGroupId = $filters['teaching_group_id'] ?? null;
        $attendanceAcademicId = $filters['academic_group_id'] ?? null;
        $attendanceTeacherId = $filters['teacher_id'] ?? null;

        if ($attendanceGroupId) {
            $studentQuery->where('student_attendances.teaching_group_id', (int) $attendanceGroupId);
        }
        if ($attendanceAcademicId) {
            $studentQuery->whereHas('teachingGroup', fn (Builder $q) => $q->where('academic_group_id', (int) $attendanceAcademicId));
        }
        if ($attendanceTeacherId && $type === 'pengajar') {
            $studentQuery->whereHas('teachingGroup', fn (Builder $q) => $q->where('teacher_id', (int) $attendanceTeacherId));
        }

        $teacherQuery = TeacherAttendance::query()
            ->where('approval_status', ApprovalStatus::Approved)
            ->whereBetween('attendance_date', [$startDate, $endDate]);

        if (! empty($filters['teacher_id'])) {
            $teacherQuery->where('teacher_id', (int) $filters['teacher_id']);
        }

        $studentSummary = $type === 'pengajar' ? null : $this->summarize($studentQuery, 'student_attendances.status');
        $teacherSummary = in_array($type, ['pengajar', 'alfa'], true) ? $this->summarize($teacherQuery, 'status') : null;

        $holidayRows = KbmHoliday::query()
            ->with(['academicGroup:id,name', 'schedule'])
            ->whereBetween('holiday_date', [$startDate, $endDate])
            ->when($attendanceAcademicId, fn (Builder $q) => $q->where('academic_group_id', (int) $attendanceAcademicId))
            ->orderBy('holiday_date')
            ->orderBy('id')
            ->get();

        $academicSchedulesByGroup = KbmSchedule::query()
            ->whereIn('academic_group_id', $holidayRows->pluck('academic_group_id')->filter()->unique()->all() ?: [0])
            ->orderBy('start_time')
            ->get()
            ->groupBy('academic_group_id')
            ->map(fn ($rows) => $rows->groupBy(fn (KbmSchedule $s): string => substr($s->start_time, 0, 5).'-'.substr($s->end_time, 0, 5))->keys()->values()->all());

        $holidays = $holidayRows->map(function (KbmHoliday $h) use ($academicSchedulesByGroup): array {
            $timeKey = $h->schedule ? substr($h->schedule->start_time, 0, 5).'-'.substr($h->schedule->end_time, 0, 5) : null;
            $slots = $academicSchedulesByGroup->get($h->academic_group_id, []);
            $idx = $timeKey !== null ? array_search($timeKey, $slots, true) : false;
            $kbmLabel = $idx !== false ? 'KBM '.($idx + 1) : 'KBM';
            $timeRange = $h->schedule?->timeRange();

            return [
                'date' => $h->holiday_date?->toDateString(),
                'academic' => $h->academicGroup?->name ?? 'Umum',
                'kbm_label' => $kbmLabel,
                'time' => $timeRange,
                'reason' => $h->reason,
                'text' => $kbmLabel.($timeRange ? " ({$timeRange} WIB)" : '').' libur karena '.$h->reason,
            ];
        })->values()->all();

        $holidayDays = $holidayRows
            ->pluck('holiday_date')
            ->map(fn ($d) => (string) $d?->toDateString())
            ->filter()
            ->unique()
            ->count();

        $summary = ($type === 'pengajar' ? $teacherSummary : $studentSummary) + [
            'libur' => $holidayDays,
        ];

        $rows = match ($type) {
            'kelompok' => $this->groupRows(
                StudentAttendance::query()
                    ->whereBetween('attendance_date', [$startDate, $endDate])
                    ->when($attendanceGroupId, fn (Builder $q) => $q->where('teaching_group_id', (int) $attendanceGroupId))
                    ->when($attendanceAcademicId, fn (Builder $q) => $q->whereHas('teachingGroup', fn (Builder $g) => $g->where('academic_group_id', (int) $attendanceAcademicId))),
                'teaching_group_id',
            ),
            'akademik' => $this->academicRows($startDate, $endDate, $attendanceAcademicId),
            'pengajar' => $this->teacherRows($startDate, $endDate, $attendanceTeacherId),
            'alfa' => [],
            default => $this->studentRows($studentQuery),
        };

        $alfaStudents = [];
        $alfaTeachers = [];

        if ($type === 'alfa') {
            $alfaStudents = $this->alfaStudents($startDate, $endDate, $attendanceGroupId);
            $alfaTeachers = $this->alfaTeachers($startDate, $endDate, $attendanceGroupId);
            $rows = [];
        }

        $notes = ($type !== 'pengajar' && ! empty($filters['include_notes']))
            ? (clone $studentQuery)->with(['student:id,nis,name', 'teachingGroup:id,name', 'schedule'])->orderByDesc('attendance_date')->limit(200)->get()
                ->map(fn (StudentAttendance $a): array => [
                    'date' => $a->attendance_date?->toDateString(),
                    'student' => $a->student?->name,
                    'group' => $a->teachingGroup?->name,
                    'status' => $a->status->value,
                    'notes' => $a->notes,
                    'setoran' => $a->setoran,
                ])
                ->concat(
                    KbmHoliday::query()
                        ->with('academicGroup:id,name')
                        ->whereBetween('holiday_date', [$startDate, $endDate])
                        ->when($attendanceAcademicId, fn (Builder $q) => $q->where('academic_group_id', (int) $attendanceAcademicId))
                        ->orderByDesc('holiday_date')
                        ->limit(50)
                        ->get()
                        ->map(fn (KbmHoliday $h): array => [
                            'date' => $h->holiday_date?->toDateString(),
                            'student' => 'Semua Santri / Pengajar',
                            'group' => $h->academicGroup?->name ?? 'Umum',
                            'status' => 'libur',
                            'notes' => 'KBM libur karena '.$h->reason,
                            'setoran' => null,
                        ]),
                )
                ->sortByDesc('date')
                ->values()
                ->all()
            : [];

        $teacherAbsenceNotes = ($type === 'pengajar' && ! empty($filters['include_absence_notes']))
            ? (clone $teacherQuery)
                ->with(['teacher:id,name', 'schedule:id,start_time,end_time'])
                ->where(function (Builder $query): void {
                    $query->where(function (Builder $q): void {
                        $q->whereNotNull('class_notes')->where('class_notes', '!=', '');
                    })->orWhere(function (Builder $q): void {
                        $q->where('status', '!=', 'izin')
                            ->whereNotNull('reason')
                            ->where('reason', '!=', '');
                    });
                })
                ->orderByDesc('attendance_date')
                ->orderByDesc('id')
                ->limit(200)
                ->get()
                ->map(fn (TeacherAttendance $a): array => [
                    'date' => $a->attendance_date?->toDateString(),
                    'time' => $a->schedule?->timeRange(),
                    'teacher' => $a->teacher?->name ?? '-',
                    'status' => $a->status->value,
                    'status_label' => $a->status->label(),
                    'class_notes' => $a->class_notes,
                    'reason' => $a->status->value !== 'izin' ? $a->reason : null,
                ])->all()
            : [];

        $teacherLeaveNotes = ($type === 'pengajar' && ! empty($filters['include_leave_notes']))
            ? (clone $teacherQuery)
                ->with(['teacher:id,name', 'schedule:id,start_time,end_time'])
                ->where(function (Builder $query): void {
                    $query->where('status', 'izin')
                        ->orWhere('source', AttendanceSource::AcademicRequest);
                })
                ->orderByDesc('attendance_date')
                ->orderByDesc('id')
                ->limit(200)
                ->get()
                ->map(fn (TeacherAttendance $a): array => [
                    'date' => $a->attendance_date?->toDateString(),
                    'time' => $a->schedule?->timeRange(),
                    'teacher' => $a->teacher?->name ?? '-',
                    'reason' => $a->reason,
                    'approval_notes' => $a->approval_notes,
                    'source_label' => $a->source->label(),
                ])->all()
            : [];

        $tests = ! empty($filters['include_tests'])
            ? StudentTest::query()
                ->with(['student:id,nis,name', 'academicGroup:id,name', 'level:id,name'])
                ->whereBetween('test_date', [$startDate, $endDate])
                ->when($attendanceAcademicId, fn ($q) => $q->where('academic_group_id', (int) $attendanceAcademicId))
                ->when(! empty($filters['student_id']), fn ($q) => $q->where('student_id', (int) $filters['student_id']))
                ->orderByDesc('test_date')
                ->limit(200)
                ->get()
                ->map(fn (StudentTest $t): array => [
                    'date' => $t->test_date?->toDateString(),
                    'student' => $t->student?->name,
                    'academic_group' => $t->academicGroup?->name,
                    'level' => $t->level?->name,
                    'test_name' => $t->test_name,
                    'stage' => $t->stage,
                    'score' => $t->score,
                    'result' => $t->result,
                    'result_label' => $t->resultLabel(),
                    'attempt_number' => $t->attempt_number,
                ])->all()
            : [];

        $promotions = ! empty($filters['include_promotions'])
            ? StudentPromotion::query()
                ->with(['student:id,nis,name', 'fromAcademicGroup:id,name', 'toAcademicGroup:id,name'])
                ->whereNotNull('promoted_at')
                ->whereBetween('promoted_at', [$start->toDateTimeString(), $end->toDateTimeString()])
                ->orderByDesc('promoted_at')
                ->limit(200)
                ->get()
                ->map(fn (StudentPromotion $p): array => [
                    'date' => $p->promoted_at?->toDateString(),
                    'student' => $p->student?->name,
                    'from' => $p->fromAcademicGroup?->name,
                    'to' => $p->toAcademicGroup?->name,
                ])->all()
            : [];

        return [
            'meta' => [
                'type' => $type,
                'type_label' => self::TYPES[$type] ?? $type,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'range_label' => $start->locale('id')->translatedFormat('j M Y').' – '.$end->locale('id')->translatedFormat('j M Y'),
                'generated_at' => now()->locale('id')->translatedFormat('j F Y H:i').' WIB',
                'options' => [
                    'include_notes' => (bool) ($filters['include_notes'] ?? false),
                    'include_absence_notes' => (bool) ($filters['include_absence_notes'] ?? false),
                    'include_leave_notes' => (bool) ($filters['include_leave_notes'] ?? false),
                    'include_tests' => (bool) ($filters['include_tests'] ?? false),
                    'include_promotions' => (bool) ($filters['include_promotions'] ?? false),
                ],
            ],
            'summary' => $summary,
            'holidays' => $holidays,
            'rows' => $rows,
            'alfa_students' => $alfaStudents,
            'alfa_teachers' => $alfaTeachers,
            'notes' => $notes,
            'teacher_absence_notes' => $teacherAbsenceNotes,
            'teacher_leave_notes' => $teacherLeaveNotes,
            'tests' => $tests,
            'promotions' => $promotions,
            'filters' => [
                'student_id' => $filters['student_id'] ?? null,
                'academic_group_id' => $attendanceAcademicId,
                'teaching_group_id' => $attendanceGroupId,
                'teacher_id' => $attendanceTeacherId,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function summarize(Builder $query, string $statusColumn): array
    {
        $rows = (clone $query)
            ->selectRaw("{$statusColumn} as status_value, count(*) as total")
            ->groupBy($statusColumn)
            ->pluck('total', 'status_value');

        $hadir = (int) ($rows['hadir'] ?? 0);
        $alfa = (int) ($rows['alfa'] ?? 0);
        $izin = (int) ($rows['izin'] ?? 0);
        $total = $hadir + $alfa + $izin;

        return [
            'hadir' => $hadir,
            'alfa' => $alfa,
            'izin' => $izin,
            'total' => $total,
            'hadir_percentage' => $total > 0 ? round($hadir / $total * 100, 1) : 0.0,
            'alfa_percentage' => $total > 0 ? round($alfa / $total * 100, 1) : 0.0,
            'izin_percentage' => $total > 0 ? round($izin / $total * 100, 1) : 0.0,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function studentRows(Builder $query): array
    {
        return (clone $query)
            ->with(['student:id,nis,name', 'teachingGroup:id,name'])
            ->selectRaw('student_attendances.student_id, count(*) as total')
            ->selectRaw("sum(case when student_attendances.status = 'hadir' then 1 else 0 end) as hadir")
            ->selectRaw("sum(case when student_attendances.status = 'alfa' then 1 else 0 end) as alfa")
            ->selectRaw("sum(case when student_attendances.status = 'izin' then 1 else 0 end) as izin")
            ->groupBy('student_attendances.student_id')
            ->orderByDesc('alfa')
            ->limit(200)
            ->get()
            ->map(function (StudentAttendance $row): array {
                $hadir = (int) $row->hadir;
                $alfa = (int) $row->alfa;
                $izin = (int) $row->izin;
                $total = $hadir + $alfa + $izin;

                return [
                    'label' => $row->student?->name ?? '-',
                    'sub' => $row->student?->nis ?? '-',
                    'hadir' => $hadir,
                    'alfa' => $alfa,
                    'izin' => $izin,
                    'total' => $total,
                    'hadir_percentage' => $total > 0 ? round($hadir / $total * 100, 1) : 0.0,
                ];
            })->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function groupRows(Builder $query, string $column): array
    {
        $ids = (clone $query)->distinct()->pluck($column)->filter()->all();
        $groups = TeachingGroup::query()->with(['teacher:id,name', 'academicGroup:id,name'])->whereIn('id', $ids ?: [0])->orderBy('name')->get();

        return $groups->map(function (TeachingGroup $group) use ($query, $column): array {
            $rows = (clone $query)->where($column, $group->id)
                ->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
            $hadir = (int) ($rows['hadir'] ?? 0);
            $alfa = (int) ($rows['alfa'] ?? 0);
            $izin = (int) ($rows['izin'] ?? 0);
            $total = $hadir + $alfa + $izin;

            return [
                'label' => $group->name,
                'sub' => ($group->teacher?->name ?? '-').' · '.($group->academicGroup?->name ?? '-'),
                'hadir' => $hadir,
                'alfa' => $alfa,
                'izin' => $izin,
                'total' => $total,
                'hadir_percentage' => $total > 0 ? round($hadir / $total * 100, 1) : 0.0,
            ];
        })->values()->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function academicRows(string $startDate, string $endDate, ?int $academicId): array
    {
        return AcademicGroup::query()
            ->with('leader:id,name')
            ->when($academicId, fn ($q) => $q->whereKey($academicId))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->map(function (AcademicGroup $group) use ($startDate, $endDate): array {
                $rows = StudentAttendance::query()
                    ->whereBetween('attendance_date', [$startDate, $endDate])
                    ->whereHas('teachingGroup', fn (Builder $q) => $q->where('academic_group_id', $group->id))
                    ->selectRaw('status, count(*) as total')
                    ->groupBy('status')
                    ->pluck('total', 'status');
                $hadir = (int) ($rows['hadir'] ?? 0);
                $alfa = (int) ($rows['alfa'] ?? 0);
                $izin = (int) ($rows['izin'] ?? 0);
                $total = $hadir + $alfa + $izin;

                return [
                    'label' => $group->name,
                    'sub' => $group->leader?->name ?? '-',
                    'hadir' => $hadir,
                    'alfa' => $alfa,
                    'izin' => $izin,
                    'total' => $total,
                    'hadir_percentage' => $total > 0 ? round($hadir / $total * 100, 1) : 0.0,
                ];
            })->values()->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function teacherRows(string $startDate, string $endDate, ?int $teacherId): array
    {
        return User::query()
            ->where('role', 'pengajar')
            ->when($teacherId, fn ($q) => $q->whereKey($teacherId))
            ->orderBy('name')
            ->get()
            ->map(function (User $teacher) use ($startDate, $endDate): array {
                $rows = TeacherAttendance::query()
                    ->where('teacher_id', $teacher->id)
                    ->where('approval_status', ApprovalStatus::Approved)
                    ->whereBetween('attendance_date', [$startDate, $endDate])
                    ->selectRaw('status, count(*) as total')
                    ->groupBy('status')
                    ->pluck('total', 'status');
                $hadir = (int) ($rows['hadir'] ?? 0);
                $alfa = (int) ($rows['alfa'] ?? 0);
                $izin = (int) ($rows['izin'] ?? 0);
                $total = $hadir + $alfa + $izin;

                return [
                    'label' => $teacher->name,
                    'sub' => $alfa >= 3 ? "Alfa {$alfa}x (perlu perhatian)" : 'Pengajar',
                    'hadir' => $hadir,
                    'alfa' => $alfa,
                    'izin' => $izin,
                    'total' => $total,
                    'hadir_percentage' => $total > 0 ? round($hadir / $total * 100, 1) : 0.0,
                ];
            })->values()->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function alfaStudents(string $startDate, string $endDate, ?int $groupFilter): array
    {
        return StudentAttendance::query()
            ->with('student:id,nis,name')
            ->where('status', 'alfa')
            ->when($groupFilter, fn (Builder $q) => $q->where('teaching_group_id', $groupFilter))
            ->whereBetween('attendance_date', [$startDate, $endDate])
            ->selectRaw('student_id, count(*) as total')
            ->groupBy('student_id')
            ->havingRaw('count(*) >= 3')
            ->orderByDesc('total')
            ->get()
            ->map(fn (StudentAttendance $row): array => [
                'name' => $row->student?->name ?? '-',
                'nis' => $row->student?->nis ?? '-',
                'total' => (int) $row->total,
            ])->values()->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function alfaTeachers(string $startDate, string $endDate, ?int $groupFilter): array
    {
        return TeacherAttendance::query()
            ->with('teacher:id,name,username')
            ->where('status', 'alfa')
            ->where('approval_status', ApprovalStatus::Approved)
            ->when($groupFilter, fn (Builder $q) => $q->whereHas('teacher.teachingGroups', fn (Builder $g) => $g->whereKey($groupFilter)))
            ->whereBetween('attendance_date', [$startDate, $endDate])
            ->selectRaw('teacher_id, count(*) as total')
            ->groupBy('teacher_id')
            ->havingRaw('count(*) >= 3')
            ->orderByDesc('total')
            ->get()
            ->map(fn (TeacherAttendance $row): array => [
                'name' => $row->teacher?->name ?? '-',
                'username' => $row->teacher?->username ?? '-',
                'total' => (int) $row->total,
            ])->values()->all();
    }
}
