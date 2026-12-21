<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AcademicGroup;
use App\Models\User;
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
                ->with('leader:id,name')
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
                ])
                ->all(),
            'leaders' => User::query()
                ->where('role', UserRole::Akademik)
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name'])
                ->all(),
        ]);
    }
}
