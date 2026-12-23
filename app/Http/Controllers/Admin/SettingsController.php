<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AcademicGroup;
use App\Models\AcademicGroupTeacher;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SettingsController extends Controller
{
    public function index(): Response
    {
        $roleCounts = User::query()
            ->selectRaw('role, count(*) as total')
            ->groupBy('role')
            ->pluck('total', 'role');

        $allTeachers = User::query()
            ->where('role', UserRole::Pengajar)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        return Inertia::render('admin/Settings', [
            'defaultRequirements' => PromotionController::CHECKLIST,
            'roles' => collect(UserRole::cases())->map(fn (UserRole $role): array => [
                'value' => $role->value,
                'label' => $role->label(),
                'count' => (int) ($roleCounts[$role->value] ?? 0),
                'description' => match ($role) {
                    UserRole::Admin => 'Akses penuh ke seluruh data, pengaturan, laporan, dan otomasi.',
                    UserRole::Supervisor => 'Memantau absensi pengajar, ACC izin, dan log WhatsApp.',
                    UserRole::Akademik => 'Mengelola absensi santri, pengajuan izin, dan kenaikan tingkat per akademik.',
                    UserRole::Pengajar => 'Mengisi absensi santri sesuai kelompok binaan dan melihat laporan PDF santri.',
                },
            ])->all(),
            'academics' => AcademicGroup::query()
                ->with(['leader:id,name', 'teachers:id,name'])
                ->withCount(['teachingGroups', 'currentStudents'])
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get()
                ->map(fn (AcademicGroup $group): array => [
                    'id' => $group->id,
                    'name' => $group->name,
                    'code' => $group->code,
                    'description' => $group->description,
                    'leader_id' => $group->leader_id,
                    'leader' => $group->leader?->name,
                    'sort_order' => $group->sort_order,
                    'teaching_groups_count' => $group->teaching_groups_count,
                    'students_count' => $group->current_students_count,
                    'promotion_requirements' => $group->promotion_requirements ?? [],
                    'test_input_teacher_ids' => $group->teachers
                        ->filter(fn (User $t): bool => (bool) ($t->pivot->can_input_tests ?? false))
                        ->pluck('id')
                        ->map(fn ($id): int => (int) $id)
                        ->values()
                        ->all(),
                    'test_input_teachers' => $group->teachers
                        ->filter(fn (User $t): bool => (bool) ($t->pivot->can_input_tests ?? false))
                        ->map(fn (User $t): array => ['id' => $t->id, 'name' => $t->name])
                        ->values()
                        ->all(),
                ])
                ->all(),
            'leaders' => User::query()
                ->where('role', UserRole::Akademik)
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name'])
                ->all(),
            'teachers' => $allTeachers->all(),
        ]);
    }

    public function updateTestPermissions(Request $request, AcademicGroup $academicGroup): RedirectResponse
    {
        $data = $request->validate([
            'teacher_ids' => ['present', 'array'],
            'teacher_ids.*' => ['integer', 'exists:users,id'],
        ]);

        $selectedIds = array_values(array_unique(array_map('intval', $data['teacher_ids'])));

        AcademicGroupTeacher::query()
            ->where('academic_group_id', $academicGroup->id)
            ->update(['can_input_tests' => false]);

        foreach ($selectedIds as $teacherId) {
            $membership = AcademicGroupTeacher::query()
                ->where('academic_group_id', $academicGroup->id)
                ->where('teacher_id', $teacherId)
                ->first();

            if ($membership) {
                $membership->update(['can_input_tests' => true]);
            } else {
                AcademicGroupTeacher::query()->create([
                    'academic_group_id' => $academicGroup->id,
                    'teacher_id' => $teacherId,
                    'is_own_group' => false,
                    'can_input_tests' => true,
                ]);
            }
        }

        return back()->with('success', "Izin input tes untuk {$academicGroup->name} berhasil diperbarui.");
    }
}
