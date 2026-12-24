<?php

namespace App\Http\Controllers\Akademik;

use App\Enums\ApprovalStatus;
use App\Enums\AttendanceStatus;
use App\Http\Controllers\Controller;
use App\Models\AcademicGroup;
use App\Models\StudentAttendance;
use App\Models\TeacherAttendance;
use App\Models\TeachingGroup;
use App\Services\AttendanceStatistics;
use App\Services\UnrecordedSessions;
use App\Support\Period;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request, AttendanceStatistics $stats, UnrecordedSessions $unrecorded): Response
    {
        $user = $request->user();
        $period = Period::fromRequest($request);
        $groupIds = $user->academicGroupIds();

        $academicGroups = AcademicGroup::query()
            ->when($groupIds !== [], fn ($q) => $q->whereIn('id', $groupIds))
            ->with(['teachers:id,name,role', 'memberships', 'teachingGroups.teacher:id,name', 'teachingGroups.students:id,name'])
            ->orderBy('name')
            ->get();

        $ownGroupIds = $academicGroups
            ->filter(fn (AcademicGroup $group): bool => $group->memberships->contains(fn ($m): bool => $m->teacher_id === $user->id && $m->is_own_group))
            ->pluck('id')
            ->all();

        $allGroupIds = $academicGroups->pluck('id')->all();

        $teachingGroups = TeachingGroup::query()
            ->whereIn('academic_group_id', $allGroupIds === [] ? [0] : $allGroupIds)
            ->with(['teacher:id,name', 'academicGroup:id,name', 'students:id,name,nis,status'])
            ->orderBy('name')
            ->get();

        $studentIds = $teachingGroups->flatMap(fn (TeachingGroup $group) => $group->students->pluck('id'))->unique()->values()->all();
        $teacherIds = $academicGroups->flatMap(fn (AcademicGroup $group) => $group->teachers->where('role.value', 'pengajar')->pluck('id'))->unique()->values()->all();

        $leaveRows = TeacherAttendance::query()
            ->with(['teacher:id,name', 'schedule:id,start_time,end_time', 'inputter:id,name', 'approver:id,name'])
            ->whereIn('teacher_id', $teacherIds === [] ? [0] : $teacherIds)
            ->whereBetween('attendance_date', [$period->startBound(), $period->endBound()])
            ->orderByDesc('attendance_date')
            ->orderByDesc('id')
            ->limit(25)
            ->get()
            ->map(fn (TeacherAttendance $a): array => [
                'id' => $a->id,
                'teacher' => $a->teacher?->name,
                'date' => $a->attendance_date?->toDateString(),
                'time' => $a->schedule?->timeRange(),
                'status' => $a->status->value,
                'status_label' => $a->status->label(),
                'source' => $a->source->value,
                'approval_status' => $a->approval_status->value,
                'approval_label' => $a->approval_status->label(),
                'inputter' => $a->inputter?->name,
                'approver' => $a->approver?->name,
                'reason' => $a->reason,
            ])->all();

        $alfaStudents = StudentAttendance::query()
            ->where('status', 'alfa')
            ->whereIn('student_id', $studentIds === [] ? [0] : $studentIds)
            ->whereBetween('attendance_date', [$period->startBound(), $period->endBound()])
            ->selectRaw('student_id, count(*) as total')
            ->groupBy('student_id')
            ->orderByDesc('total')
            ->limit(10)
            ->with('student:id,name,nis')
            ->get()
            ->map(fn (StudentAttendance $row): array => [
                'student_id' => $row->student_id,
                'name' => $row->student?->name ?? '-',
                'nis' => $row->student?->nis ?? '-',
                'total' => (int) $row->total,
            ])->all();

        $unrecordedToday = $unrecorded->forDate(now(), onlyPastGrace: true)
            ->filter(fn (array $session): bool => in_array($session['group']->academic_group_id, $allGroupIds, true))
            ->map(fn (array $session): array => [
                'teaching_group' => $session['group']->name,
                'teacher' => $session['teacher']->name,
                'time' => $session['schedule']->timeRange(),
                'students_count' => $session['students_count'],
            ])
            ->values()
            ->all();

        $trendMode = $request->query('trend_mode') === 'monthly' ? 'monthly' : 'yearly';
        $trendYear = $request->integer('trend_year') ?: $period->year;
        $trendMonth = max(1, min(12, $request->integer('trend_month') ?: $period->month));
        $trendPeriod = $trendMode === 'monthly'
            ? Period::month($trendMonth, $trendYear)
            : Period::year($trendYear);

        $todayStudentRecords = StudentAttendance::query()
            ->whereIn('student_id', $studentIds ?: [0])
            ->whereDate('attendance_date', now()->toDateString())
            ->get(['status']);
        $todayStudentHadir = $todayStudentRecords->where('status', AttendanceStatus::Hadir)->count();
        $todayStudentTotal = $todayStudentRecords->count();

        $todayTeacherRecords = TeacherAttendance::query()
            ->whereIn('teacher_id', $teacherIds ?: [0])
            ->where('approval_status', ApprovalStatus::Approved)
            ->whereDate('attendance_date', now()->toDateString())
            ->get(['status']);
        $todayTeacherHadir = $todayTeacherRecords->where('status', AttendanceStatus::Hadir)->count();
        $todayTeacherTotal = $todayTeacherRecords->count();

        return Inertia::render('akademik/Dashboard', [
            'period' => $period->toArray(),
            'trendFilter' => [
                'mode' => $trendMode,
                'year' => $trendYear,
                'month' => $trendMonth,
            ],
            'studentStats' => $stats->students($studentIds, $period),
            'teacherStats' => $stats->teachers($teacherIds, $period),
            'todayStudentStats' => [
                'hadir' => $todayStudentHadir,
                'total' => $todayStudentTotal,
                'hadir_percentage' => $todayStudentTotal > 0 ? round(($todayStudentHadir / $todayStudentTotal) * 100, 1) : 0.0,
            ],
            'todayTeacherStats' => [
                'hadir' => $todayTeacherHadir,
                'total' => $todayTeacherTotal,
                'hadir_percentage' => $todayTeacherTotal > 0 ? round(($todayTeacherHadir / $todayTeacherTotal) * 100, 1) : 0.0,
            ],
            'yearlyStudentTrend' => $stats->students($studentIds, $trendPeriod)['trend'],
            'yearlyTeacherTrend' => $stats->teachers($teacherIds, $trendPeriod)['trend'],
            'alfaStudents' => $alfaStudents,
            'unrecordedToday' => $unrecordedToday,
            'groups' => $academicGroups->map(fn (AcademicGroup $group): array => [
                'id' => $group->id,
                'name' => $group->name,
                'description' => $group->description,
                'is_own_group' => in_array($group->id, $ownGroupIds, true),
                'teachers' => $group->teachers->map(fn ($teacher): array => [
                    'id' => $teacher->id,
                    'name' => $teacher->name,
                    'role' => $teacher->role->label(),
                    'is_own_group' => (bool) $teacher->pivot->is_own_group,
                ])->values()->all(),
                'teaching_groups_count' => $group->teachingGroups->count(),
                'students_count' => $group->teachingGroups->sum(fn (TeachingGroup $tg): int => $tg->students->count()),
            ])->all(),
            'teachingGroups' => $teachingGroups->map(fn (TeachingGroup $group): array => [
                'id' => $group->id,
                'name' => $group->name,
                'teacher' => $group->teacher?->name,
                'academic_group' => $group->academicGroup?->name,
                'students_count' => $group->students->count(),
                'students' => $group->students->map(fn ($student): array => [
                    'id' => $student->id,
                    'nis' => $student->nis,
                    'name' => $student->name,
                    'status' => $student->status->value,
                ])->values()->all(),
            ])->all(),
            'leaveStatus' => $leaveRows,
            'counts' => [
                'own_groups' => count($ownGroupIds),
                'academic_groups' => count($allGroupIds),
                'teaching_groups' => $teachingGroups->count(),
                'students' => count($studentIds),
                'own_group_students' => $teachingGroups->whereIn('academic_group_id', $ownGroupIds)->sum(fn (TeachingGroup $tg): int => $tg->students->count()),
                'teachers' => count($teacherIds),
                'pending_leaves' => collect($leaveRows)->where('approval_status', 'pending')->count(),
                'unrecorded_today' => count($unrecordedToday),
            ],
        ]);
    }
}
