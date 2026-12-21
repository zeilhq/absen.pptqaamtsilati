<?php

namespace App\Http\Controllers\Admin;

use App\Models\AcademicGroup;
use App\Models\AcademicGroupTeacher;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\User;
use App\Support\WaNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class TeacherController extends Controller
{
    /**
     * @return array<int, UserRole>
     */
    private function managedRoles(): array
    {
        return [UserRole::Pengajar, UserRole::Akademik, UserRole::Supervisor];
    }

    public function index(): Response
    {
        $roles = array_map(fn (UserRole $role): string => $role->value, $this->managedRoles());

        return Inertia::render('admin/Teachers', [
            'academics' => AcademicGroup::query()->orderBy('sort_order')->get(['id', 'name']),
            'teachers' => User::query()
                ->whereIn('role', $roles)
                ->with([
                    'teachingGroups:id,name,teacher_id',
                    'teachingGroups.students:id,name,nis',
                    'academicGroups:id,name',
                    'ledAcademicGroups:id,name,leader_id',
                ])
                ->withCount(['teachingGroups', 'academicGroupMemberships'])
                ->orderBy('role')
                ->orderBy('name')
                ->get()
                ->map(function (User $user): array {
                    $students = $user->role === UserRole::Pengajar
                        ? $user->teachingGroups->flatMap(fn ($group) => $group->students)
                        : $user->academicGroups->flatMap(fn ($group) => Student::query()
                            ->where('current_academic_group_id', $group->id)
                            ->orWhereHas('teachingGroups', fn ($q) => $q->where('academic_group_id', $group->id))
                            ->get(['id', 'name', 'nis']));

                    return [
                        'id' => $user->id,
                        'name' => $user->name,
                        'username' => $user->username,
                        'email' => $user->email,
                        'role' => $user->role->value,
                        'role_label' => $user->role->label(),
                        'is_active' => $user->is_active,
                        'wa_number' => $user->wa_number,
                        'position' => $user->position,
                        'division' => $user->division,
                        'address' => $user->address,
                        'photo_url' => $user->photo_path ? Storage::disk('public')->url($user->photo_path) : null,
                        'teaching_groups_count' => $user->teaching_groups_count,
                        'academic_groups_count' => $user->academic_group_memberships_count,
                        'groups' => $user->teachingGroups->map(fn ($g): array => ['id' => $g->id, 'name' => $g->name])->values()->all(),
                        'led_academic_groups' => $user->ledAcademicGroups->map(fn ($g): array => ['id' => $g->id, 'name' => $g->name])->values()->all(),
                        'academic_groups' => $user->academicGroups->map(fn ($g): array => ['id' => $g->id, 'name' => $g->name])->values()->all(),
                        'students' => $students->unique('id')->values()->map(fn ($s): array => [
                            'id' => $s->id,
                            'nis' => $s->nis,
                            'name' => $s->name,
                        ])->all(),
                    ];
                })->all(),
            'roleOptions' => collect($this->managedRoles())->map(fn (UserRole $role): array => [
                'value' => $role->value,
                'label' => $role->label(),
            ])->all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $academicGroupId = $data['academic_group_id'] ?? null;
        unset($data['photo'], $data['academic_group_id']);
        $data['wa_number'] = WaNumber::normalize($data['wa_number'] ?? null);

        if ($photoPath = $this->storePhoto($request)) {
            $data['photo_path'] = $photoPath;
        }

        $user = User::query()->create($data);

        if ($academicGroupId && in_array($user->role, [UserRole::Pengajar, UserRole::Akademik], true)) {
            AcademicGroupTeacher::query()->firstOrCreate([
                'academic_group_id' => (int) $academicGroupId,
                'teacher_id' => $user->id,
            ]);
        }

        return back()->with('success', 'Akun berhasil ditambahkan.');
    }

    public function update(Request $request, User $teacher): RedirectResponse
    {
        abort_unless(in_array($teacher->role, $this->managedRoles(), true), 404);

        $data = $this->validated($request, $teacher->id);
        unset($data['photo'], $data['password'], $data['academic_group_id']);
        $data['wa_number'] = WaNumber::normalize($data['wa_number'] ?? null);

        if (filled($request->input('password'))) {
            $data['password'] = $request->validate([
                'password' => ['required', 'string', Password::min(8)],
            ])['password'];
        }

        if ($photoPath = $this->storePhoto($request)) {
            if ($teacher->photo_path) {
                Storage::disk('public')->delete($teacher->photo_path);
            }
            $data['photo_path'] = $photoPath;
        }

        $teacher->update($data);

        return back()->with('success', 'Akun berhasil diperbarui.');
    }

    public function resetPassword(Request $request, User $teacher): RedirectResponse
    {
        abort_unless(in_array($teacher->role, $this->managedRoles(), true), 404);

        $data = $request->validate([
            'password' => ['required', 'string', Password::min(8)],
        ]);

        $teacher->update(['password' => $data['password']]);

        return back()->with('success', "Kata sandi {$teacher->name} berhasil direset.");
    }

    public function toggleActive(User $teacher): RedirectResponse
    {
        abort_unless(in_array($teacher->role, $this->managedRoles(), true), 404);

        $teacher->update(['is_active' => ! $teacher->is_active]);

        return back()->with('success', $teacher->is_active ? 'Akun diaktifkan.' : 'Akun dinonaktifkan.');
    }

    public function destroy(User $teacher): RedirectResponse
    {
        abort_unless(in_array($teacher->role, $this->managedRoles(), true), 404);

        if (
            $teacher->teachingGroups()->exists()
            || $teacher->academicGroupMemberships()->exists()
            || $teacher->teacherAttendances()->exists()
        ) {
            return back()->with('error', 'Akun masih terhubung dengan kelompok atau absensi. Nonaktifkan saja bila tidak lagi aktif.');
        }

        if ($teacher->photo_path) {
            Storage::disk('public')->delete($teacher->photo_path);
        }

        $teacher->delete();

        return back()->with('success', 'Akun berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?int $ignoreId = null): array
    {
        $roles = array_map(fn (UserRole $role): string => $role->value, $this->managedRoles());

        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'username' => ['required', 'string', 'alpha_dash', 'max:50', Rule::unique('users', 'username')->ignore($ignoreId)],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($ignoreId)],
            'role' => ['required', Rule::in($roles)],
            'wa_number' => ['nullable', 'string', 'max:20', function (string $attribute, mixed $value, \Closure $fail): void {
                if ($value !== null && $value !== '' && ! WaNumber::isValid(WaNumber::normalize((string) $value))) {
                    $fail('Nomor WhatsApp tidak valid. Contoh: 081234567890.');
                }
            }],
            'position' => ['nullable', 'string', 'max:120'],
            'division' => ['nullable', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:500'],
            'academic_group_id' => ['nullable', 'integer', 'exists:academic_groups,id'],
            'is_active' => ['sometimes', 'boolean'],
            'photo' => ['nullable', 'image', 'max:2048'],
            'password' => [$ignoreId === null ? 'required' : 'nullable', 'string', Password::min(8)],
        ]);
    }

    private function storePhoto(Request $request): ?string
    {
        $file = $request->file('photo');

        return $file instanceof UploadedFile ? $file->store('photos/teachers', 'public') : null;
    }
}
