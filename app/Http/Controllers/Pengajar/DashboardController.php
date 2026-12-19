<?php

namespace App\Http\Controllers\Pengajar;

use App\Http\Controllers\Controller;
use App\Models\StudentAttendance;
use App\Models\TeachingGroup;
use App\Services\AttendanceStatistics;
use App\Services\EffectiveSchedule;
use App\Services\UnrecordedSessions;
use App\Support\Period;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request, AttendanceStatistics $stats, EffectiveSchedule $effective, UnrecordedSessions $unrecorded): Response
    {
        $user = $request->user();
        $period = Period::fromRequest($request);

        $groups = TeachingGroup::query()
            ->where('teacher_id', $user->id)
            ->with(['academicGroup:id,name', 'students:id,name,nis,status'])
            ->orderBy('name')
            ->get();

        $studentIds = $groups->flatMap(fn (TeachingGroup $group) => $group->students->pluck('id'))->unique()->values()->all();
        $studentStats = $stats->students($studentIds, $period);

        $alfaStudents = StudentAttendance::query()
            ->where('status', 'alfa')
            ->whereIn('student_id', $studentIds === [] ? [0] : $studentIds)
            ->whereBetween('attendance_date', [$period->startBound(), $period->endBound()])
            ->selectRaw('student_id, count(*) as total')
            ->groupBy('student_id')
            ->orderByDesc('total')
            ->limit(8)
            ->with('student:id,name,nis')
            ->get()
            ->map(fn (StudentAttendance $row): array => [
                'student_id' => $row->student_id,
                'name' => $row->student?->name ?? '-',
                'nis' => $row->student?->nis ?? '-',
                'total' => (int) $row->total,
            ])->all();

        $today = now();
        $unrecordedToday = $unrecorded->forDate($today)
            ->filter(fn (array $session): bool => $session['teacher']->id === $user->id)
            ->map(fn (array $session): array => [
                'teaching_group' => $session['group']->name,
                'time' => $session['schedule']->timeRange(),
                'students_count' => $session['students_count'],
            ])->values()->all();

        return Inertia::render('pengajar/Dashboard', [
            'period' => $period->toArray(),
            'studentStats' => $studentStats,
            'groups' => $groups->map(fn (TeachingGroup $group): array => [
                'id' => $group->id,
                'name' => $group->name,
                'academic_group' => $group->academicGroup?->name,
                'students_count' => $group->students->count(),
            ])->values()->all(),
            'alfaStudents' => $alfaStudents,
            'todaySchedules' => $effective->forTeacherOnDate($user, $today)->map(fn ($schedule): array => [
                'id' => $schedule->id,
                'time' => $schedule->timeRange(),
                'academic' => $schedule->academicGroup?->name,
            ])->values()->all(),
            'unrecordedToday' => $unrecordedToday,
            'counts' => [
                'groups' => $groups->count(),
                'students' => count($studentIds),
                'schedules_today' => $effective->forTeacherOnDate($user, $today)->count(),
                'unrecorded_today' => count($unrecordedToday),
            ],
        ]);
    }
}
