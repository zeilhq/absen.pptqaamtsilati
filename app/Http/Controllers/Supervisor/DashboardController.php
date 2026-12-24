<?php

namespace App\Http\Controllers\Supervisor;

use App\Enums\ApprovalStatus;
use App\Enums\AttendanceStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\TeacherAttendance;
use App\Models\User;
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
        $period = Period::fromRequest($request);
        $teacherIds = User::query()->where('role', UserRole::Pengajar)->pluck('id')->all();
        $studentIds = Student::query()->pluck('id')->all();

        $pendingLeaves = TeacherAttendance::query()
            ->with(['teacher', 'schedule', 'inputter'])
            ->where('approval_status', ApprovalStatus::Pending)
            ->orderBy('attendance_date')
            ->limit(10)
            ->get()
            ->map(fn (TeacherAttendance $a): array => [
                'id' => $a->id,
                'teacher' => $a->teacher?->name,
                'date' => $a->attendance_date?->toDateString(),
                'time' => $a->schedule?->timeRange(),
                'reason' => $a->reason,
                'requested_by' => $a->inputter?->name,
            ])->all();

        $alfaStudents = StudentAttendance::query()
            ->where('status', 'alfa')
            ->whereBetween('attendance_date', [$period->startBound(), $period->endBound()])
            ->selectRaw('student_id, count(*) as total')
            ->groupBy('student_id')
            ->orderByDesc('total')
            ->limit(10)
            ->with('student')
            ->get()
            ->map(fn (StudentAttendance $row): array => [
                'student_id' => $row->student_id,
                'name' => $row->student?->name ?? '-',
                'nis' => $row->student?->nis ?? '-',
                'total' => (int) $row->total,
            ])->all();

        $today = now();
        $unrecordedToday = $unrecorded->forDate($today, onlyPastGrace: true);

        $trendMode = $request->query('trend_mode') === 'monthly' ? 'monthly' : 'yearly';
        $trendYear = $request->integer('trend_year') ?: $period->year;
        $trendMonth = max(1, min(12, $request->integer('trend_month') ?: $period->month));
        $trendPeriod = $trendMode === 'monthly'
            ? Period::month($trendMonth, $trendYear)
            : Period::year($trendYear);

        $todayStudentRecords = StudentAttendance::query()
            ->whereIn('student_id', $studentIds ?: [0])
            ->whereDate('attendance_date', $today->toDateString())
            ->get(['status']);
        $todayStudentHadir = $todayStudentRecords->where('status', AttendanceStatus::Hadir)->count();
        $todayStudentTotal = $todayStudentRecords->count();

        $todayTeacherRecords = TeacherAttendance::query()
            ->whereIn('teacher_id', $teacherIds ?: [0])
            ->where('approval_status', ApprovalStatus::Approved)
            ->whereDate('attendance_date', $today->toDateString())
            ->get(['status']);
        $todayTeacherHadir = $todayTeacherRecords->where('status', AttendanceStatus::Hadir)->count();
        $todayTeacherTotal = $todayTeacherRecords->count();

        return Inertia::render('supervisor/Dashboard', [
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
            'pendingLeaves' => $pendingLeaves,
            'alfaStudents' => $alfaStudents,
            'unrecordedToday' => $unrecordedToday->take(8)->map(fn (array $session): array => [
                'teaching_group' => $session['group']->name,
                'teacher' => $session['teacher']->name,
                'time' => $session['schedule']->timeRange(),
                'students_count' => $session['students_count'],
            ])->values()->all(),
            'counts' => [
                'pending_leaves' => TeacherAttendance::query()->where('approval_status', ApprovalStatus::Pending)->count(),
                'unrecorded_today' => $unrecordedToday->count(),
                'teachers' => count($teacherIds),
                'students' => count($studentIds),
            ],
        ]);
    }
}
