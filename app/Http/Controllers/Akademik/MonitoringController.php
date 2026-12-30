<?php

namespace App\Http\Controllers\Akademik;

use App\Enums\ApprovalStatus;
use App\Enums\AttendanceStatus;
use App\Enums\StudentStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AcademicGroup;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\TeacherAttendance;
use App\Models\TeachingGroup;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MonitoringController extends Controller
{
    public function teachers(Request $request): Response
    {
        $rawMonth = (string) $request->query('month', '');
        $month = preg_match('/^\d{4}-\d{2}$/', $rawMonth) === 1
            ? $rawMonth
            : CarbonImmutable::today()->format('Y-m');

        $startDate = CarbonImmutable::parse($month.'-01')->startOfMonth()->toDateString();
        $endDate = CarbonImmutable::parse($month.'-01')->endOfMonth()->toDateString();

        $user = $request->user();
        $allowedAcademicIds = $user->academicGroupIds();

        $academics = AcademicGroup::query()
            ->when($allowedAcademicIds !== [], fn ($q) => $q->whereIn('id', $allowedAcademicIds))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name']);

        $selectedAcademicId = $request->integer('academic_group_id') ?: null;
        if ($selectedAcademicId && $allowedAcademicIds !== [] && ! in_array($selectedAcademicId, $allowedAcademicIds, true)) {
            $selectedAcademicId = $academics->first()?->id;
        }

        $targetAcademicIds = $selectedAcademicId
            ? [$selectedAcademicId]
            : $academics->pluck('id')->all();

        $teachingGroups = TeachingGroup::query()
            ->whereIn('academic_group_id', $targetAcademicIds ?: [0])
            ->with(['teacher:id,name', 'academicGroup:id,name'])
            ->get();

        $teacherIdsFromGroups = $teachingGroups->pluck('teacher_id')->filter()->unique();
        $teacherIdsFromAcademics = User::query()
            ->where('role', UserRole::Pengajar)
            ->whereHas('academicGroups', fn ($q) => $q->whereIn('academic_groups.id', $targetAcademicIds ?: [0]))
            ->pluck('id');

        $teacherIds = $teacherIdsFromGroups->merge($teacherIdsFromAcademics)->unique()->values()->all();

        $teachers = User::query()
            ->whereIn('id', $teacherIds ?: [0])
            ->orderBy('name')
            ->get(['id', 'name', 'phone']);

        $records = TeacherAttendance::query()
            ->with(['schedule:id,start_time,end_time'])
            ->whereIn('teacher_id', $teacherIds ?: [0])
            ->where('approval_status', ApprovalStatus::Approved)
            ->whereBetween('attendance_date', [$startDate, $endDate])
            ->orderBy('attendance_date')
            ->orderBy('id')
            ->get();

        $dailyTrend = $records
            ->groupBy(fn (TeacherAttendance $r): string => (string) $r->attendance_date?->toDateString())
            ->sortKeys()
            ->map(function ($dayRecords, string $date): array {
                $hadir = $dayRecords->where('status', AttendanceStatus::Hadir)->count();
                $izin = $dayRecords->where('status', AttendanceStatus::Izin)->count();
                $alfa = $dayRecords->where('status', AttendanceStatus::Alfa)->count();
                $total = $hadir + $izin + $alfa;

                return [
                    'date' => $date,
                    'hadir' => $hadir,
                    'izin' => $izin,
                    'alfa' => $alfa,
                    'total' => $total,
                    'hadir_percentage' => $total > 0 ? round(($hadir / $total) * 100, 1) : 0.0,
                ];
            })
            ->values()
            ->all();

        $groupedRecords = $records->groupBy('teacher_id');
        $groupsByTeacher = $teachingGroups->groupBy('teacher_id');

        $rows = $teachers->map(function (User $teacher) use ($groupedRecords, $groupsByTeacher): array {
            $items = $groupedRecords->get($teacher->id, collect());
            $hadir = $items->where('status', AttendanceStatus::Hadir)->count();
            $izin = $items->where('status', AttendanceStatus::Izin)->count();
            $alfa = $items->where('status', AttendanceStatus::Alfa)->count();
            $total = $hadir + $izin + $alfa;
            $pct = $total > 0 ? round(($hadir / $total) * 100, 1) : 0.0;

            $groups = $groupsByTeacher->get($teacher->id, collect())
                ->map(fn (TeachingGroup $g): string => $g->name.($g->academicGroup ? " ({$g->academicGroup->name})" : ''))
                ->values()
                ->all();

            $calendarDays = $items
                ->groupBy(fn (TeacherAttendance $r): string => (string) $r->attendance_date?->toDateString())
                ->map(function ($dayItems): string {
                    if ($dayItems->contains('status', AttendanceStatus::Alfa)) {
                        return 'alfa';
                    }
                    if ($dayItems->contains('status', AttendanceStatus::Izin)) {
                        return 'izin';
                    }

                    return 'hadir';
                })
                ->all();

            return [
                'id' => $teacher->id,
                'name' => $teacher->name,
                'phone' => $teacher->phone,
                'groups' => $groups,
                'hadir' => $hadir,
                'izin' => $izin,
                'alfa' => $alfa,
                'total' => $total,
                'hadir_percentage' => $pct,
                'calendarDays' => $calendarDays,
                'history' => $items->sortByDesc('attendance_date')->values()->map(fn (TeacherAttendance $r): array => [
                    'id' => $r->id,
                    'date' => $r->attendance_date?->toDateString(),
                    'time' => $r->schedule?->timeRange(),
                    'status' => $r->status->value,
                    'status_label' => $r->status->label(),
                    'reason' => $r->reason,
                    'class_notes' => $r->class_notes,
                ])->all(),
            ];
        })->values()->all();

        $summaryHadir = $records->where('status', AttendanceStatus::Hadir)->count();
        $summaryIzin = $records->where('status', AttendanceStatus::Izin)->count();
        $summaryAlfa = $records->where('status', AttendanceStatus::Alfa)->count();
        $summaryTotal = $summaryHadir + $summaryIzin + $summaryAlfa;

        return Inertia::render('akademik/TeacherMonitoring', [
            'month' => $month,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'academics' => $academics->all(),
            'selectedAcademicId' => $selectedAcademicId,
            'dailyTrend' => $dailyTrend,
            'summary' => [
                'teachers' => count($rows),
                'hadir' => $summaryHadir,
                'izin' => $summaryIzin,
                'alfa' => $summaryAlfa,
                'total' => $summaryTotal,
                'hadir_percentage' => $summaryTotal > 0 ? round(($summaryHadir / $summaryTotal) * 100, 1) : 0.0,
            ],
            'rows' => $rows,
        ]);
    }

    public function students(Request $request): Response
    {
        [$startDate, $endDate] = $this->resolveDateRange($request);
        $user = $request->user();
        $allowedAcademicIds = $user->academicGroupIds();

        $academics = AcademicGroup::query()
            ->when($allowedAcademicIds !== [], fn ($q) => $q->whereIn('id', $allowedAcademicIds))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name']);

        $selectedAcademicId = $request->integer('academic_group_id') ?: null;
        if ($selectedAcademicId && $allowedAcademicIds !== [] && ! in_array($selectedAcademicId, $allowedAcademicIds, true)) {
            $selectedAcademicId = $academics->first()?->id;
        }

        $targetAcademicIds = $selectedAcademicId
            ? [$selectedAcademicId]
            : $academics->pluck('id')->all();

        $teachingGroups = TeachingGroup::query()
            ->whereIn('academic_group_id', $targetAcademicIds ?: [0])
            ->with(['teacher:id,name', 'academicGroup:id,name'])
            ->orderBy('name')
            ->get();

        $selectedGroupId = $request->integer('teaching_group_id') ?: null;
        if ($selectedGroupId && ! $teachingGroups->contains('id', $selectedGroupId)) {
            $selectedGroupId = null;
        }

        $filteredGroupIds = $selectedGroupId
            ? [$selectedGroupId]
            : $teachingGroups->pluck('id')->all();

        $students = Student::query()
            ->where('status', StudentStatus::Active->value)
            ->whereHas('teachingGroups', fn ($q) => $q->whereIn('teaching_groups.id', $filteredGroupIds ?: [0]))
            ->with(['teachingGroups' => fn ($q) => $q->whereIn('teaching_groups.id', $filteredGroupIds ?: [0])->with('academicGroup:id,name')])
            ->orderBy('name')
            ->get(['id', 'nis', 'name', 'dormitory']);

        $studentIds = $students->pluck('id')->all();

        $records = StudentAttendance::query()
            ->with(['schedule:id,start_time,end_time', 'teachingGroup:id,name'])
            ->whereIn('student_id', $studentIds ?: [0])
            ->when($selectedGroupId, fn ($q) => $q->where('teaching_group_id', $selectedGroupId))
            ->whereBetween('attendance_date', [$startDate, $endDate])
            ->orderByDesc('attendance_date')
            ->orderByDesc('id')
            ->get();

        $groupedRecords = $records->groupBy('student_id');

        $rows = $students->map(function (Student $student) use ($groupedRecords): array {
            $items = $groupedRecords->get($student->id, collect());
            $hadir = $items->where('status', AttendanceStatus::Hadir)->count();
            $alfa = $items->where('status', AttendanceStatus::Alfa)->count();
            $izin = $items->where('status', AttendanceStatus::Izin)->count();
            $total = $hadir + $alfa + $izin;
            $pct = $total > 0 ? round(($hadir / $total) * 100, 1) : 0.0;

            return [
                'id' => $student->id,
                'nis' => $student->nis,
                'name' => $student->name,
                'dormitory' => $student->dormitory,
                'groups' => $student->teachingGroups->map(
                    fn (TeachingGroup $g): string => $g->name.($g->academicGroup ? " ({$g->academicGroup->name})" : ''),
                )->values()->all(),
                'hadir' => $hadir,
                'alfa' => $alfa,
                'izin' => $izin,
                'total' => $total,
                'hadir_percentage' => $pct,
                'history' => $items->take(30)->map(fn (StudentAttendance $r): array => [
                    'id' => $r->id,
                    'date' => $r->attendance_date?->toDateString(),
                    'time' => $r->schedule?->timeRange(),
                    'group' => $r->teachingGroup?->name,
                    'status' => $r->status->value,
                    'status_label' => $r->status->label(),
                    'setoran' => $r->setoran,
                    'notes' => $r->notes,
                ])->values()->all(),
            ];
        })->values()->all();

        $summaryHadir = $records->where('status', AttendanceStatus::Hadir)->count();
        $summaryAlfa = $records->where('status', AttendanceStatus::Alfa)->count();
        $summaryIzin = $records->where('status', AttendanceStatus::Izin)->count();
        $summaryTotal = $summaryHadir + $summaryAlfa + $summaryIzin;

        return Inertia::render('akademik/StudentMonitoring', [
            'startDate' => $startDate,
            'endDate' => $endDate,
            'academics' => $academics->all(),
            'selectedAcademicId' => $selectedAcademicId,
            'teachingGroups' => $teachingGroups->map(fn (TeachingGroup $g): array => [
                'id' => $g->id,
                'name' => $g->name,
                'teacher' => $g->teacher?->name,
            ])->values()->all(),
            'selectedGroupId' => $selectedGroupId,
            'summary' => [
                'students' => count($rows),
                'hadir' => $summaryHadir,
                'alfa' => $summaryAlfa,
                'izin' => $summaryIzin,
                'total' => $summaryTotal,
                'hadir_percentage' => $summaryTotal > 0 ? round(($summaryHadir / $summaryTotal) * 100, 1) : 0.0,
            ],
            'rows' => $rows,
        ]);
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function resolveDateRange(Request $request): array
    {
        $rawStart = (string) $request->query('start_date', '');
        $rawEnd = (string) $request->query('end_date', '');

        $startDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawStart) === 1
            ? $rawStart
            : CarbonImmutable::today()->startOfMonth()->toDateString();

        $endDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawEnd) === 1
            ? $rawEnd
            : CarbonImmutable::today()->toDateString();

        if ($startDate > $endDate) {
            [$startDate, $endDate] = [$endDate, $startDate];
        }

        return [$startDate, $endDate];
    }
}
