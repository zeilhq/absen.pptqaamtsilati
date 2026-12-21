<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ApprovalStatus;
use App\Enums\AttendanceStatus;
use App\Enums\DayOfWeek;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AcademicGroup;
use App\Models\KbmHoliday;
use App\Models\KbmSchedule;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\TeacherAttendance;
use App\Models\TeachingGroup;
use App\Models\User;
use App\Services\AttendanceStatistics;
use App\Support\Period;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request, AttendanceStatistics $stats): Response
    {
        $period = Period::fromRequest($request);
        $teacherIds = User::query()->where('role', UserRole::Pengajar)->pluck('id')->all();
        $studentIds = Student::query()->pluck('id')->all();

        $topAlfa = StudentAttendance::query()
            ->where('status', 'alfa')
            ->whereBetween('attendance_date', [$period->startBound(), $period->endBound()])
            ->selectRaw('student_id, count(*) as total')
            ->groupBy('student_id')
            ->havingRaw('count(*) >= 3')
            ->orderByDesc('total')
            ->with('student')
            ->get()
            ->map(fn (StudentAttendance $row): array => [
                'student_id' => $row->student_id,
                'name' => $row->student?->name ?? '-',
                'nis' => $row->student?->nis ?? '-',
                'total' => (int) $row->total,
            ])->values()->all();

        $teacherAlfa = TeacherAttendance::query()
            ->where('status', 'alfa')
            ->where('approval_status', ApprovalStatus::Approved)
            ->whereBetween('attendance_date', [$period->startBound(), $period->endBound()])
            ->selectRaw('teacher_id, count(*) as total')
            ->groupBy('teacher_id')
            ->havingRaw('count(*) >= 3')
            ->orderByDesc('total')
            ->with('teacher')
            ->get()
            ->map(fn (TeacherAttendance $row): array => [
                'teacher_id' => $row->teacher_id,
                'name' => $row->teacher?->name ?? '-',
                'username' => $row->teacher?->username ?? '-',
                'total' => (int) $row->total,
            ])->values()->all();

        $academicGroups = AcademicGroup::query()->orderBy('sort_order')->orderBy('name')->get();

        $scheduleSummary = $academicGroups->map(fn (AcademicGroup $group): array => [
            'id' => $group->id,
            'name' => $group->name,
            'slots' => KbmSchedule::query()
                ->where('academic_group_id', $group->id)
                ->orderBy('day_of_week')
                ->orderBy('start_time')
                ->get()
                ->map(fn (KbmSchedule $s): array => [
                    'id' => $s->id,
                    'day' => DayOfWeek::tryFrom($s->day_of_week)?->label() ?? '-',
                    'time' => $s->timeRange(),
                ])->values()->all(),
        ])->all();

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

        return Inertia::render('admin/Dashboard', [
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
            'counts' => [
                'teachers' => count($teacherIds),
                'students' => count($studentIds),
                'academic_groups' => $academicGroups->count(),
                'teaching_groups' => TeachingGroup::query()->count(),
                'pending_leaves' => TeacherAttendance::query()->where('approval_status', ApprovalStatus::Pending)->count(),
                'schedules' => KbmSchedule::query()->count(),
                'holidays' => KbmHoliday::query()
                    ->whereBetween('holiday_date', [$period->startBound(), $period->endBound()])
                    ->distinct('holiday_date')
                    ->count('holiday_date'),
            ],
            'topAlfa' => $topAlfa,
            'teacherAlfa' => $teacherAlfa,
            'scheduleSummary' => $scheduleSummary,
            'groupsSummary' => TeachingGroup::query()
                ->with('teacher')
                ->withCount('students')
                ->orderBy('name')
                ->get()
                ->map(fn (TeachingGroup $g): array => [
                    'id' => $g->id,
                    'name' => $g->name,
                    'teacher' => $g->teacher?->name,
                    'students_count' => $g->students_count,
                ])->all(),
        ]);
    }
}
