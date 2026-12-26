<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AcademicGroup;
use App\Models\AcademicGroupTeacher;
use App\Models\KbmSchedule;
use App\Models\User;
use App\Support\WaNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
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
        return [UserRole::Admin, UserRole::Pengajar, UserRole::Akademik, UserRole::Supervisor];
    }

    public function index(): Response
    {
        $roles = array_map(fn (UserRole $role): string => $role->value, $this->managedRoles());

        $hasPendingColumn = Schema::hasColumn('users', 'pending_approval');

        return Inertia::render('admin/Teachers', [
            'academics' => AcademicGroup::query()->orderBy('sort_order')->get(['id', 'name']),
            'pendingRegistrations' => $hasPendingColumn
                ? User::query()
                    ->where('pending_approval', true)
                    ->orderByDesc('created_at')
                    ->get()
                    ->map(fn (User $user): array => [
                        'id' => $user->id,
                        'name' => $user->name,
                        'username' => $user->username,
                        'email' => $user->email,
                        'google_email' => $user->google_email,
                        'google_avatar' => $user->google_avatar,
                        'wa_number' => $user->wa_number,
                        'position' => $user->position,
                        'address' => $user->address,
                        'pending_note' => $user->pending_note,
                        'created_at' => $user->created_at?->toIso8601String(),
                    ])->all()
                : [],
            'teachers' => User::query()
                ->whereIn('role', $roles)
                ->when($hasPendingColumn, fn ($query) => $query->where(function ($sub): void {
                    $sub->where('pending_approval', false)->orWhereNull('pending_approval');
                }))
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
                        'google_connected' => filled($user->google_id),
                        'google_email' => $user->google_email,
                        'photo_url' => $user->photo_path ? Storage::disk('public')->url($user->photo_path) : null,
                        'teaching_groups_count' => $user->teaching_groups_count,
                        'academic_groups_count' => $user->academic_group_memberships_count,
                        'groups' => $user->teachingGroups->map(fn ($g): array => ['id' => $g->id, 'name' => $g->name])->values()->all(),
                        'led_academic_groups' => $user->ledAcademicGroups->map(fn ($g): array => ['id' => $g->id, 'name' => $g->name])->values()->all(),
                        'academic_groups' => $user->academicGroups->map(fn ($g): array => ['id' => $g->id, 'name' => $g->name])->values()->all(),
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

        if ($academicGroupId && in_array($user->role, [UserRole::Admin, UserRole::Pengajar, UserRole::Akademik, UserRole::Supervisor], true)) {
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

    public function approveGoogle(Request $request, User $teacher): RedirectResponse
    {
        abort_unless($teacher->pending_approval, 404);

        $roles = array_map(fn (UserRole $role): string => $role->value, $this->managedRoles());
        $data = $request->validate([
            'mode' => ['required', Rule::in(['activate', 'merge'])],
            'role' => ['nullable', 'required_if:mode,activate', Rule::in($roles)],
            'academic_group_id' => ['nullable', 'integer', 'exists:academic_groups,id'],
            'target_user_id' => ['nullable', 'required_if:mode,merge', 'integer', Rule::exists('users', 'id')->where(fn ($q) => $q->where('pending_approval', false)->orWhereNull('pending_approval'))],
        ], [
            'role.required_if' => 'Pilih role untuk akun baru.',
            'target_user_id.required_if' => 'Pilih akun yang akan digabungkan.',
        ]);

        if ($data['mode'] === 'merge') {
            $target = User::query()
                ->where(function ($sub): void {
                    $sub->where('pending_approval', false)->orWhereNull('pending_approval');
                })
                ->findOrFail((int) $data['target_user_id']);

            if (User::query()->where('google_id', $teacher->google_id)->whereKeyNot($teacher->id)->whereKeyNot($target->id)->exists()) {
                return back()->with('error', 'Akun Google ini sudah terhubung dengan akun lain.');
            }

            $googlePayload = [
                'google_id' => $teacher->google_id,
                'google_email' => $teacher->google_email,
                'google_avatar' => $teacher->google_avatar,
                'google_connected_at' => $teacher->google_connected_at ?? now(),
            ];

            if (! $target->wa_number && $teacher->wa_number) {
                $googlePayload['wa_number'] = $teacher->wa_number;
            }
            if (! $target->address && $teacher->address) {
                $googlePayload['address'] = $teacher->address;
            }

            $pendingName = $teacher->name;
            $googleEmail = $teacher->google_email ?? $teacher->email;
            $teacher->delete();
            $target->update($googlePayload);

            return back()->with('success', "Pendaftaran {$pendingName} ({$googleEmail}) digabungkan ke akun {$target->name}.");
        }

        $teacher->update([
            'role' => $data['role'],
            'is_active' => true,
            'pending_approval' => false,
            'pending_note' => null,
        ]);

        if (! empty($data['academic_group_id'])) {
            AcademicGroupTeacher::query()->firstOrCreate([
                'academic_group_id' => (int) $data['academic_group_id'],
                'teacher_id' => $teacher->id,
            ]);
        }

        return back()->with('success', "Akun {$teacher->name} berhasil diverifikasi dan diaktifkan.");
    }

    public function rejectGoogle(User $teacher): RedirectResponse
    {
        abort_unless($teacher->pending_approval, 404);

        $name = $teacher->name;
        $teacher->delete();

        return back()->with('success', "Pendaftaran {$name} ditolak dan dihapus.");
    }

    public function destroy(User $teacher): RedirectResponse
    {
        abort_unless(in_array($teacher->role, $this->managedRoles(), true), 404);

        if (
            $teacher->teachingGroups()->exists()
            || $teacher->teachingGroupsViaPivot()->exists()
            || KbmSchedule::query()->where('teacher_id', $teacher->id)->exists()
            || $teacher->teacherAttendances()->exists()
        ) {
            return back()->with('error', 'Akun masih terhubung dengan kelompok atau absensi. Nonaktifkan saja bila tidak lagi aktif.');
        }

        $teacher->academicGroups()->detach();
        $teacher->teachingGroupsViaPivot()->detach();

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
