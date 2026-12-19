<?php

namespace App\Http\Controllers\Akademik;

use App\Http\Controllers\Controller;
use App\Models\AcademicGroup;
use App\Models\TeacherAttendance;
use App\Models\TeachingGroup;
use App\Services\AttendanceStatistics;
use App\Support\Period;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request, AttendanceStatistics $stats): Response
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

        return Inertia::render('akademik/Dashboard', [
            'period' => $period->toArray(),
            'studentStats' => $stats->students($studentIds, $period),
            'teacherStats' => $stats->teachers($teacherIds, $period),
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
            ],
        ]);
    }
}
