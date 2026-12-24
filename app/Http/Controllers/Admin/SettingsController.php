<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AcademicGroup;
use App\Models\AcademicGroupTeacher;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class SettingsController extends Controller
{
    public const MENU_PERMISSIONS = [
        'supervisor' => [
            'supervisor-dashboard' => 'Dashboard',
            'supervisor-students' => 'Data Anak',
            'supervisor-teacher-attendance' => 'Absensi Pengajar',
            'supervisor-student-attendance' => 'Absensi Santri',
            'supervisor-leave-requests' => 'ACC Izin Pengajar',
            'supervisor-holidays' => 'Libur KBM',
            'supervisor-substitutions' => 'Pengganti Pengajar',
            'supervisor-groups' => 'Kelompok',
            'supervisor-tests' => 'Hasil Tes',
            'supervisor-monitoring' => 'Pantauan & Koordinasi',
            'supervisor-reports' => 'Export Laporan',
            'supervisor-account' => 'Pengaturan Akun',
        ],
        'akademik' => [
            'akademik-dashboard' => 'Dashboard',
            'akademik-students' => 'Data Anak',
            'akademik-student-attendance' => 'Absensi Santri',
            'akademik-leave-requests' => 'Input Izin Pengajar',
            'akademik-teacher-monitoring' => 'Absen Pengajar',
            'akademik-teacher-attendance' => 'Input Absen Pengajar',
            'akademik-student-monitoring' => 'Monitor Santri',
            'akademik-monitoring' => 'Pemantauan',
            'akademik-tests' => 'Hasil Tes',
            'akademik-promotions' => 'Kenaikan Tingkat',
            'akademik-reports' => 'Laporan PDF Santri',
            'akademik-account' => 'Pengaturan Akun',
        ],
        'pengajar' => [
            'pengajar-dashboard' => 'Dashboard',
            'pengajar-students' => 'Data Anak',
            'pengajar-student-attendance' => 'Absensi Santri',
            'pengajar-tests' => 'Hasil Tes',
            'pengajar-reports' => 'Laporan PDF Santri',
            'pengajar-account' => 'Pengaturan Akun',
        ],
    ];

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
            'menuPermissions' => [
                'menus' => self::MENU_PERMISSIONS,
                'roles' => collect(['supervisor', 'akademik', 'pengajar'])->mapWithKeys(function (string $role): array {
                    $allowed = DB::table('role_menu_permissions')->where('role', $role)->pluck('allowed', 'menu_key');

                    return [$role => collect(self::MENU_PERMISSIONS[$role])->map(fn (string $label, string $key): array => [
                        'key' => $key,
                        'label' => $label,
                        'allowed' => $allowed->has($key) ? (bool) $allowed[$key] : true,
                    ])->values()->all()];
                })->all(),
                'users' => User::query()
                    ->whereIn('role', [UserRole::Supervisor, UserRole::Akademik, UserRole::Pengajar])
                    ->where('is_active', true)
                    ->orderBy('name')
                    ->get(['id', 'name', 'role'])
                    ->map(fn (User $user): array => [
                        'id' => $user->id,
                        'name' => $user->name,
                        'role' => $user->role->value,
                        'overrides' => DB::table('user_menu_permissions')
                            ->where('user_id', $user->id)
                            ->pluck('allowed', 'menu_key')
                            ->map(fn ($allowed): bool => (bool) $allowed)
                            ->all(),
                    ])
                    ->all(),
            ],
        ]);
    }

    public function updateMenuPermissions(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'role' => ['required', 'string', 'in:supervisor,akademik,pengajar'],
            'permissions' => ['required', 'array'],
            'permissions.*' => ['boolean'],
        ]);

        foreach ($data['permissions'] as $menuKey => $allowed) {
            if (! array_key_exists($menuKey, self::MENU_PERMISSIONS[$data['role']])) {
                continue;
            }

            DB::table('role_menu_permissions')->updateOrInsert(
                ['role' => $data['role'], 'menu_key' => $menuKey],
                ['allowed' => (bool) $allowed, 'updated_at' => now(), 'created_at' => now()],
            );
        }

        return back()->with('success', 'Permission menu role berhasil diperbarui.');
    }

    public function updateUserMenuPermissions(Request $request, User $user): RedirectResponse
    {
        abort_unless(in_array($user->role, [UserRole::Supervisor, UserRole::Akademik, UserRole::Pengajar], true), 404);

        $data = $request->validate([
            'overrides' => ['present', 'array'],
            'overrides.*' => ['nullable', 'boolean'],
        ]);

        DB::table('user_menu_permissions')->where('user_id', $user->id)->delete();
        foreach ($data['overrides'] as $menuKey => $allowed) {
            if (! array_key_exists($menuKey, self::MENU_PERMISSIONS[$user->role->value]) || $allowed === null) {
                continue;
            }

            DB::table('user_menu_permissions')->insert([
                'user_id' => $user->id,
                'menu_key' => $menuKey,
                'allowed' => (bool) $allowed,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return back()->with('success', "Permission menu {$user->name} berhasil diperbarui.");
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
