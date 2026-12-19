<?php

namespace App\Http\Controllers\Supervisor;

use App\Enums\ApprovalStatus;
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
        $unrecordedToday = $unrecorded->forDate($today);

        return Inertia::render('supervisor/Dashboard', [
            'period' => $period->toArray(),
            'studentStats' => $stats->students($studentIds, $period),
            'teacherStats' => $stats->teachers($teacherIds, $period),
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
