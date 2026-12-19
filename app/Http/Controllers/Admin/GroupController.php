<?php

namespace App\Http\Controllers\Admin;

use App\Actions\AssignAcademicGroupTeachersAction;
use App\Actions\SyncTeachingGroupStudentsAction;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AcademicGroup;
use App\Models\AcademicLevel;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\TeachingGroup;
use App\Models\User;
use App\Support\Period;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class GroupController extends Controller
{
    public function index(Request $request): Response
    {
        $period = Period::fromRequest($request);
        $academicFilter = $request->integer('academic_group_id') ?: null;

        $attendanceRows = StudentAttendance::query()
            ->whereBetween('attendance_date', [$period->startBound(), $period->endBound()])
            ->selectRaw('teaching_group_id, status, count(*) as total')
            ->groupBy('teaching_group_id', 'status')
            ->get()
            ->groupBy('teaching_group_id');

        return Inertia::render('admin/Groups', [
            'period' => $period->toArray(),
            'selectedAcademicId' => $academicFilter,
            'academicGroups' => AcademicGroup::query()
                ->with(['teachers' => fn ($q) => $q->orderBy('name'), 'leader:id,name', 'levels'])
                ->withCount('teachingGroups')
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get()
                ->map(fn (AcademicGroup $group): array => [
                    'id' => $group->id,
                    'name' => $group->name,
                    'code' => $group->code,
                    'description' => $group->description,
                    'leader' => $group->leader?->name,
                    'leader_id' => $group->leader_id,
                    'sort_order' => $group->sort_order,
                    'teaching_groups_count' => $group->teaching_groups_count,
                    'levels' => $group->levels->map(fn (AcademicLevel $level): array => [
                        'id' => $level->id,
                        'name' => $level->name,
                        'order' => $level->order,
                    ])->all(),
                    'teachers' => $group->teachers->map(fn (User $teacher): array => [
                        'id' => $teacher->id,
                        'name' => $teacher->name,
                        'role' => $teacher->role->value,
                        'role_label' => $teacher->role->label(),
                        'is_own_group' => (bool) $teacher->pivot->is_own_group,
                    ])->values()->all(),
                ])->all(),
            'teachingGroups' => TeachingGroup::query()
                ->with(['teacher', 'academicGroup', 'level', 'students' => fn ($q) => $q->orderBy('name')])
                ->when($academicFilter, fn ($q) => $q->where('academic_group_id', $academicFilter))
                ->orderBy('name')
                ->get()
                ->map(function (TeachingGroup $group) use ($attendanceRows): array {
                    $stats = ['hadir' => 0, 'alfa' => 0, 'izin' => 0];
                    foreach ($attendanceRows->get($group->id, collect()) as $row) {
                        $key = $row->status?->value;
                        if (is_string($key) && array_key_exists($key, $stats)) {
                            $stats[$key] = (int) $row->total;
                        }
                    }
                    $total = array_sum($stats);

                    return [
                        'id' => $group->id,
                        'name' => $group->name,
                        'teacher_id' => $group->teacher_id,
                        'teacher' => $group->teacher?->name,
                        'academic_group_id' => $group->academic_group_id,
                        'academic_group' => $group->academicGroup?->name,
                        'academic_level_id' => $group->academic_level_id,
                        'level' => $group->level?->name,
                        'students' => $group->students->map(fn (Student $student): array => [
                            'id' => $student->id,
                            'nis' => $student->nis,
                            'name' => $student->name,
                        ])->values()->all(),
                        'attendance' => $stats + [
                            'total' => $total,
                            'hadir_percentage' => $total > 0 ? round($stats['hadir'] / $total * 100, 1) : 0.0,
                        ],
                    ];
                })->all(),
            'teachers' => User::query()
                ->whereIn('role', [UserRole::Pengajar->value, UserRole::Akademik->value])
                ->orderBy('name')
                ->get(['id', 'name', 'role', 'is_active'])
                ->map(fn (User $user): array => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'role' => $user->role->value,
                    'role_label' => $user->role->label(),
                    'is_active' => $user->is_active,
                ])->all(),
            'students' => Student::query()
                ->orderBy('name')
                ->get(['id', 'nis', 'name', 'status', 'current_academic_group_id', 'current_level_id'])
                ->map(fn (Student $student): array => [
                    'id' => $student->id,
                    'nis' => $student->nis,
                    'name' => $student->name,
                    'status' => $student->status->value,
                    'status_label' => $student->status->label(),
                    'current_academic_group_id' => $student->current_academic_group_id,
                    'current_level_id' => $student->current_level_id,
                ])->all(),
        ]);
    }

    public function storeTeachingGroup(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'academic_group_id' => ['nullable', 'integer', 'exists:academic_groups,id'],
            'academic_level_id' => ['nullable', 'integer', 'exists:academic_levels,id'],
            'teacher_id' => ['required', 'integer', Rule::exists('users', 'id')->where('role', 'pengajar')],
        ]);

        TeachingGroup::query()->create($data);

        return back()->with('success', 'Kelompok pengajar berhasil ditambahkan.');
    }

    public function updateTeachingGroup(Request $request, TeachingGroup $teachingGroup): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'academic_group_id' => ['nullable', 'integer', 'exists:academic_groups,id'],
            'academic_level_id' => ['nullable', 'integer', 'exists:academic_levels,id'],
            'teacher_id' => ['required', 'integer', Rule::exists('users', 'id')->where('role', 'pengajar')],
        ]);

        $teachingGroup->update($data);

        return back()->with('success', 'Kelompok pengajar berhasil diperbarui.');
    }

    public function destroyTeachingGroup(TeachingGroup $teachingGroup): RedirectResponse
    {
        if (StudentAttendance::query()->where('teaching_group_id', $teachingGroup->id)->exists()) {
            return back()->with('error', 'Kelompok pengajar sudah memiliki riwayat absensi sehingga tidak dapat dihapus.');
        }

        $teachingGroup->delete();

        return back()->with('success', 'Kelompok pengajar berhasil dihapus.');
    }

    public function syncStudents(Request $request, TeachingGroup $teachingGroup, SyncTeachingGroupStudentsAction $action): RedirectResponse
    {
        $data = $request->validate([
            'student_ids' => ['present', 'array'],
            'student_ids.*' => ['integer', 'exists:students,id'],
        ]);

        $action->handle($teachingGroup, $data['student_ids'], $request->user());

        return back()->with('success', 'Anggota kelompok pengajar berhasil diperbarui.');
    }

    public function storeAcademicGroup(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
            'code' => ['nullable', 'string', 'max:30'],
            'leader_id' => ['nullable', 'integer', 'exists:users,id'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        AcademicGroup::query()->create($data);

        return back()->with('success', 'Kelompok akademik berhasil ditambahkan.');
    }

    public function updateAcademicGroup(Request $request, AcademicGroup $academicGroup): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
            'code' => ['nullable', 'string', 'max:30'],
            'leader_id' => ['nullable', 'integer', 'exists:users,id'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $academicGroup->update($data);

        return back()->with('success', 'Kelompok akademik berhasil diperbarui.');
    }

    public function destroyAcademicGroup(AcademicGroup $academicGroup): RedirectResponse
    {
        if ($academicGroup->teachingGroups()->exists() || $academicGroup->levels()->exists() || $academicGroup->currentStudents()->exists()) {
            return back()->with('error', 'Kelompok akademik masih memiliki level, kelompok pengajar, atau santri. Kosongkan terlebih dahulu.');
        }

        $academicGroup->delete();

        return back()->with('success', 'Kelompok akademik berhasil dihapus.');
    }

    public function assignTeachers(Request $request, AcademicGroup $academicGroup, AssignAcademicGroupTeachersAction $action): RedirectResponse
    {
        $data = $request->validate([
            'members' => ['present', 'array'],
            'members.*.user_id' => ['required', 'integer', 'exists:users,id'],
            'members.*.is_own_group' => ['boolean'],
        ]);

        $action->handle($academicGroup, $data['members'], $request->user());

        return back()->with('success', 'Pengajar kelompok akademik berhasil diperbarui.');
    }
}
