<?php

namespace App\Http\Controllers\Admin;

use App\Actions\AssignAcademicGroupTeachersAction;
use App\Actions\SyncTeachingGroupStudentsAction;
use App\Enums\DayOfWeek;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AcademicGroup;
use App\Models\AcademicLevel;
use App\Models\KbmSchedule;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\TeacherKbmSession;
use App\Models\TeachingGroup;
use App\Models\User;
use App\Services\Telegram\TelegramNotifier;
use App\Support\Period;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class GroupController extends Controller
{
    public function index(Request $request): Response
    {
        $period = Period::fromRequest($request);
        $user = $request->user();
        $role = $user?->role;
        $allowedAcademicIds = [];
        if ($role === UserRole::Akademik && $user) {
            $allowedAcademicIds = $this->allowedAcademicIds($user);
        }

        $academicGroups = AcademicGroup::query()
            ->when(
                $role === UserRole::Akademik,
                fn ($q) => $q->whereIn('id', $allowedAcademicIds ?: [0]),
            )
            ->with(['teachers' => fn ($q) => $q->orderBy('name'), 'leader:id,name', 'levels'])
            ->withCount('teachingGroups')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $academicFilter = $request->integer('academic_group_id') ?: ($academicGroups->first()?->id);

        $rawStart = $request->string('start_date')->toString();
        $rawEnd = $request->string('end_date')->toString();
        $isValidRange = preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawStart) === 1
            && preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawEnd) === 1
            && $rawStart <= $rawEnd;

        $startDate = $isValidRange ? $rawStart : substr((string) $period->startBound(), 0, 10);
        $endDate = $isValidRange ? $rawEnd : substr((string) $period->endBound(), 0, 10);

        $attendanceRows = StudentAttendance::query()
            ->whereBetween('attendance_date', [$startDate, $endDate])
            ->selectRaw('teaching_group_id, student_id, status, count(*) as total')
            ->groupBy('teaching_group_id', 'student_id', 'status')
            ->get()
            ->groupBy('teaching_group_id');

        $dailyRows = StudentAttendance::query()
            ->whereBetween('attendance_date', [$startDate, $endDate])
            ->selectRaw('teaching_group_id, attendance_date, status, count(*) as total')
            ->groupBy('teaching_group_id', 'attendance_date', 'status')
            ->orderBy('attendance_date')
            ->get()
            ->groupBy('teaching_group_id');

        $baseUrl = match ($role) {
            UserRole::Supervisor => '/supervisor/groups',
            UserRole::Akademik => '/akademik/student-monitoring',
            default => '/admin/groups',
        };

        $academicSchedules = [];
        if ($academicFilter) {
            $rawSchedules = KbmSchedule::query()
                ->where('academic_group_id', $academicFilter)
                ->whereNull('teacher_id')
                ->orderBy('day_of_week')
                ->orderBy('start_time')
                ->get(['id', 'day_of_week', 'start_time', 'end_time']);

            foreach ($rawSchedules->groupBy('day_of_week') as $dayInt => $dayRows) {
                $dayEnum = DayOfWeek::tryFrom((int) $dayInt);
                $idx = 0;
                $uniqueSlots = $dayRows->unique(
                    fn (KbmSchedule $s): string => substr($s->start_time, 0, 5).'-'.substr($s->end_time, 0, 5),
                )->sortBy('start_time')->values();

                foreach ($uniqueSlots as $slot) {
                    $idx++;
                    $academicSchedules[] = [
                        'id' => $slot->id,
                        'day_of_week' => (int) $dayInt,
                        'day_label' => $dayEnum?->label() ?? 'Hari '.$dayInt,
                        'slot_label' => 'KBM '.$idx,
                        'time' => $slot->timeRange(),
                    ];
                }
            }
        }

        $teacherKbmSessions = [];
        if ($academicFilter && Schema::hasTable('teacher_kbm_sessions')) {
            $teacherKbmSessions = TeacherKbmSession::query()
                ->where('academic_group_id', $academicFilter)
                ->get(['teacher_id', 'kbm_schedule_ids'])
                ->mapWithKeys(fn (TeacherKbmSession $row): array => [
                    (string) $row->teacher_id => array_values(array_map('intval', $row->kbm_schedule_ids ?? [])),
                ])
                ->all();
        }

        return Inertia::render('admin/Groups', [
            'readOnly' => $role === UserRole::Supervisor,
            'groupEndpointBase' => $role === UserRole::Akademik ? '/akademik/groups' : '/admin/groups',
            'baseUrl' => $baseUrl,
            'pageTitle' => $role === UserRole::Akademik ? 'Kelompok Pengajar & Santri' : null,
            'period' => $period->toArray(),
            'dateRange' => [
                'start_date' => $startDate,
                'end_date' => $endDate,
            ],
            'selectedAcademicId' => $academicFilter,
            'academicSchedules' => $academicSchedules,
            'teacherKbmSessions' => $teacherKbmSessions,
            'academicGroups' => $academicGroups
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
                ->with([
                    'teacher',
                    'teachers' => fn ($q) => $q->orderBy('name'),
                    'academicGroup',
                    'level',
                    'students' => fn ($q) => $q->orderBy('name'),
                ])
                ->when($academicFilter, fn ($q) => $q->where('academic_group_id', $academicFilter))
                ->orderBy('name')
                ->get()
                ->map(function (TeachingGroup $group) use ($attendanceRows, $dailyRows): array {
                    $stats = ['hadir' => 0, 'alfa' => 0, 'izin' => 0];
                    $perStudent = [];

                    foreach ($attendanceRows->get($group->id, collect()) as $row) {
                        $key = $row->status?->value;
                        if (is_string($key) && array_key_exists($key, $stats)) {
                            $count = (int) $row->total;
                            $stats[$key] += $count;
                            $studentId = (int) $row->student_id;
                            $perStudent[$studentId] ??= ['hadir' => 0, 'alfa' => 0, 'izin' => 0];
                            $perStudent[$studentId][$key] += $count;
                        }
                    }
                    $total = array_sum($stats);

                    $dailyMap = [];
                    foreach ($dailyRows->get($group->id, collect()) as $row) {
                        $dateKey = substr((string) $row->attendance_date, 0, 10);
                        $statusKey = $row->status?->value;
                        if ($dateKey !== '' && is_string($statusKey) && in_array($statusKey, ['hadir', 'alfa', 'izin'], true)) {
                            $dailyMap[$dateKey] ??= ['hadir' => 0, 'alfa' => 0, 'izin' => 0];
                            $dailyMap[$dateKey][$statusKey] += (int) $row->total;
                        }
                    }
                    ksort($dailyMap);
                    $daily = [];
                    foreach ($dailyMap as $dateKey => $dStats) {
                        $dTotal = array_sum($dStats);
                        $daily[] = [
                            'date' => $dateKey,
                            'hadir' => $dStats['hadir'],
                            'alfa' => $dStats['alfa'],
                            'izin' => $dStats['izin'],
                            'total' => $dTotal,
                            'hadir_percentage' => $dTotal > 0 ? round($dStats['hadir'] / $dTotal * 100, 1) : 0.0,
                        ];
                    }

                    $teachers = $group->teachers;
                    if ($teachers->isEmpty() && $group->teacher) {
                        $teachers = collect([$group->teacher]);
                    }

                    return [
                        'id' => $group->id,
                        'name' => $group->name,
                        'teacher_id' => $group->teacher_id,
                        'teacher' => $group->teacher?->name,
                        'teachers' => $teachers->map(fn (User $teacher): array => [
                            'id' => $teacher->id,
                            'name' => $teacher->name,
                            'role' => $teacher->role->value,
                            'role_label' => $teacher->role->label(),
                        ])->values()->all(),
                        'academic_group_id' => $group->academic_group_id,
                        'academic_group' => $group->academicGroup?->name,
                        'academic_level_id' => $group->academic_level_id,
                        'level' => $group->level?->name,
                        'students' => $group->students->map(function (Student $student) use ($perStudent): array {
                            $sStats = $perStudent[$student->id] ?? ['hadir' => 0, 'alfa' => 0, 'izin' => 0];
                            $sTotal = array_sum($sStats);

                            return [
                                'id' => $student->id,
                                'nis' => $student->nis,
                                'name' => $student->name,
                                'attendance' => $sStats + [
                                    'total' => $sTotal,
                                    'hadir_percentage' => $sTotal > 0 ? round($sStats['hadir'] / $sTotal * 100, 1) : 0.0,
                                ],
                            ];
                        })->values()->all(),
                        'attendance' => $stats + [
                            'total' => $total,
                            'hadir_percentage' => $total > 0 ? round($stats['hadir'] / $total * 100, 1) : 0.0,
                        ],
                        'daily' => $daily,
                    ];
                })->all(),
            'teachers' => User::query()
                ->whereIn('role', [
                    UserRole::Pengajar->value,
                    UserRole::Akademik->value,
                    UserRole::Supervisor->value,
                    UserRole::Admin->value,
                ])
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
                ->get(['id', 'nis', 'name', 'status', 'dormitory', 'current_academic_group_id', 'current_level_id'])
                ->map(fn (Student $student): array => [
                    'id' => $student->id,
                    'nis' => $student->nis,
                    'name' => $student->name,
                    'status' => $student->status->value,
                    'status_label' => $student->status->label(),
                    'dormitory' => $student->dormitory,
                    'current_academic_group_id' => $student->current_academic_group_id,
                    'current_level_id' => $student->current_level_id,
                ])->all(),
        ]);
    }

    public function storeTeachingGroup(Request $request, TelegramNotifier $telegram): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'academic_group_id' => ['nullable', 'integer', 'exists:academic_groups,id'],
            'academic_level_id' => ['nullable', 'integer', 'exists:academic_levels,id'],
            'teacher_id' => ['nullable', 'integer', Rule::exists('users', 'id')],
            'teacher_ids' => ['nullable', 'array'],
            'teacher_ids.*' => ['integer', Rule::exists('users', 'id')],
        ]);

        $academicId = isset($data['academic_group_id']) ? (int) $data['academic_group_id'] : null;
        $this->ensureAcademicAccess($request, $academicId);

        $teacherIds = $this->resolveTeacherIds($data);
        if ($teacherIds === []) {
            return back()->withErrors(['teacher_ids' => 'Pilih minimal 1 pengajar untuk kelompok ini.']);
        }

        $group = TeachingGroup::query()->create([
            'name' => $data['name'],
            'academic_group_id' => $academicId,
            'academic_level_id' => $data['academic_level_id'] ?? null,
            'teacher_id' => $teacherIds[0],
        ]);
        $group->teachers()->sync($teacherIds);
        $group->load(['academicGroup:id,name', 'teachers:id,name']);

        $teacherNames = $group->teachers->pluck('name')->implode(', ') ?: '-';
        $academicName = $group->academicGroup?->name ?? 'Tanpa akademik';
        $line = "Tambah kelompok pengajar {$group->name} ({$academicName}) — Pengajar: {$teacherNames}";
        $telegram->groupChanged(
            "teaching:{$group->id}:create:".substr(sha1($line), 0, 10),
            $line,
            $request->user(),
        );

        return back()->with('success', 'Kelompok berhasil ditambahkan.');
    }

    public function updateTeacherSessions(Request $request, AcademicGroup $academicGroup, User $teacher, TelegramNotifier $telegram): RedirectResponse
    {
        $this->ensureAcademicAccess($request, $academicGroup->id);

        $data = $request->validate([
            'mode' => ['required', Rule::in(['all', 'custom'])],
            'kbm_schedule_ids' => ['nullable', 'array'],
            'kbm_schedule_ids.*' => ['integer'],
        ]);

        $scheduleCatalog = $this->scheduleLabelsForAcademic($academicGroup->id);

        $existing = TeacherKbmSession::query()
            ->where('teacher_id', $teacher->id)
            ->where('academic_group_id', $academicGroup->id)
            ->first();

        $beforeIds = $existing ? array_values(array_map('intval', $existing->kbm_schedule_ids ?? [])) : null;
        $beforeLabel = $beforeIds === null
            ? 'Semua sesi'
            : ($beforeIds === [] ? 'Tidak ada sesi' : $this->formatScheduleIds($beforeIds, $scheduleCatalog));

        if ($data['mode'] === 'all') {
            TeacherKbmSession::query()
                ->where('teacher_id', $teacher->id)
                ->where('academic_group_id', $academicGroup->id)
                ->delete();

            $afterIds = null;
            $afterLabel = 'Semua sesi';
            $message = "Sesi KBM {$teacher->name} dikembalikan ke semua sesi {$academicGroup->name}.";
        } else {
            $validIds = KbmSchedule::query()
                ->where('academic_group_id', $academicGroup->id)
                ->whereNull('teacher_id')
                ->whereIn('id', array_map('intval', $data['kbm_schedule_ids'] ?? []))
                ->pluck('id')
                ->map(fn ($id): int => (int) $id)
                ->values()
                ->all();

            if ($existing) {
                $existing->update(['kbm_schedule_ids' => $validIds]);
            } else {
                TeacherKbmSession::query()->create([
                    'teacher_id' => $teacher->id,
                    'academic_group_id' => $academicGroup->id,
                    'kbm_schedule_ids' => $validIds,
                ]);
            }

            $afterIds = $validIds;
            $afterLabel = $validIds === [] ? 'Tidak ada sesi' : $this->formatScheduleIds($validIds, $scheduleCatalog);
            $message = "Sesi KBM {$teacher->name} di {$academicGroup->name} berhasil disimpan (".count($validIds).' sesi).';
        }

        $diffParts = [];
        if ($beforeIds !== null && $afterIds !== null) {
            $added = array_values(array_diff($afterIds, $beforeIds));
            $removed = array_values(array_diff($beforeIds, $afterIds));
            if ($added !== []) {
                $diffParts[] = 'tambah: '.$this->formatScheduleIds($added, $scheduleCatalog);
            }
            if ($removed !== []) {
                $diffParts[] = 'hapus: '.$this->formatScheduleIds($removed, $scheduleCatalog);
            }
        }

        $line = "Sesi KBM {$teacher->name} ({$academicGroup->name}): {$beforeLabel} → {$afterLabel}"
            .($diffParts !== [] ? ' ('.implode('; ', $diffParts).')' : '');

        $telegram->scheduleChanged(
            "teacher_session:{$academicGroup->id}:{$teacher->id}:".substr(sha1(json_encode([$beforeIds, $afterIds]).now()->format('YmdHis')), 0, 12),
            $line,
            $request->user(),
        );

        return back()->with('success', $message);
    }

    public function updateTeachingGroup(Request $request, TeachingGroup $teachingGroup, TelegramNotifier $telegram): RedirectResponse
    {
        $this->ensureAcademicAccess($request, $teachingGroup->academic_group_id);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'academic_group_id' => ['nullable', 'integer', 'exists:academic_groups,id'],
            'academic_level_id' => ['nullable', 'integer', 'exists:academic_levels,id'],
            'teacher_id' => ['nullable', 'integer', Rule::exists('users', 'id')],
            'teacher_ids' => ['nullable', 'array'],
            'teacher_ids.*' => ['integer', Rule::exists('users', 'id')],
        ]);

        $newAcademicId = isset($data['academic_group_id']) ? (int) $data['academic_group_id'] : null;
        $this->ensureAcademicAccess($request, $newAcademicId);

        $teacherIds = $this->resolveTeacherIds($data);
        if ($teacherIds === []) {
            return back()->withErrors(['teacher_ids' => 'Pilih minimal 1 pengajar untuk kelompok ini.']);
        }

        $teachingGroup->load(['academicGroup:id,name', 'teachers:id,name']);
        $oldName = $teachingGroup->name;
        $oldAcademic = $teachingGroup->academicGroup?->name ?? 'Tanpa akademik';
        $oldTeachers = $teachingGroup->teachers->pluck('name')->sort()->values()->all();
        $oldTeacherIds = $teachingGroup->teachers->pluck('id')->map(fn ($id): int => (int) $id)->sort()->values()->all();

        $payload = [
            'name' => $data['name'],
            'academic_group_id' => $newAcademicId,
            'teacher_id' => $teacherIds[0],
        ];
        if (array_key_exists('academic_level_id', $data)) {
            $payload['academic_level_id'] = $data['academic_level_id'];
        }

        $teachingGroup->update($payload);
        $teachingGroup->teachers()->sync($teacherIds);
        $teachingGroup->load(['academicGroup:id,name', 'teachers:id,name']);

        $newAcademic = $teachingGroup->academicGroup?->name ?? 'Tanpa akademik';
        $newTeachers = $teachingGroup->teachers->pluck('name')->sort()->values()->all();
        $newTeacherIds = $teachingGroup->teachers->pluck('id')->map(fn ($id): int => (int) $id)->sort()->values()->all();

        $changes = [];
        if ($oldName !== $teachingGroup->name) {
            $changes[] = "nama: {$oldName} → {$teachingGroup->name}";
        }
        if ($oldAcademic !== $newAcademic) {
            $changes[] = "akademik: {$oldAcademic} → {$newAcademic}";
        }
        if ($oldTeacherIds !== $newTeacherIds) {
            $added = User::query()->whereIn('id', array_diff($newTeacherIds, $oldTeacherIds))->pluck('name')->all();
            $removed = User::query()->whereIn('id', array_diff($oldTeacherIds, $newTeacherIds))->pluck('name')->all();
            $teacherParts = [];
            if ($added !== []) {
                $teacherParts[] = 'tambah: '.implode(', ', $added);
            }
            if ($removed !== []) {
                $teacherParts[] = 'hapus: '.implode(', ', $removed);
            }
            $changes[] = 'pengajar: '.(implode(', ', $oldTeachers) ?: '-').' → '.(implode(', ', $newTeachers) ?: '-')
                .($teacherParts !== [] ? ' ('.implode('; ', $teacherParts).')' : '');
        }

        $line = "Perbarui kelompok pengajar {$teachingGroup->name} ({$newAcademic})"
            .($changes !== [] ? ' — '.implode('; ', $changes) : ' — tanpa perubahan data utama');

        $telegram->groupChanged(
            "teaching:{$teachingGroup->id}:update:".substr(sha1($line.now()->format('YmdHis')), 0, 12),
            $line,
            $request->user(),
        );

        return back()->with('success', 'Kelompok berhasil diperbarui.');
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<int, int>
     */
    private function resolveTeacherIds(array $data): array
    {
        $ids = [];
        if (isset($data['teacher_ids']) && is_array($data['teacher_ids'])) {
            foreach ($data['teacher_ids'] as $id) {
                $ids[] = (int) $id;
            }
        } elseif (! empty($data['teacher_id'])) {
            $ids[] = (int) $data['teacher_id'];
        }

        return array_values(array_unique(array_filter($ids)));
    }

    public function destroyTeachingGroup(Request $request, TeachingGroup $teachingGroup, TelegramNotifier $telegram): RedirectResponse
    {
        $this->ensureAcademicAccess($request, $teachingGroup->academic_group_id);

        if (StudentAttendance::query()->where('teaching_group_id', $teachingGroup->id)->exists()) {
            return back()->with('error', 'Kelompok pengajar sudah memiliki riwayat absensi sehingga tidak dapat dihapus.');
        }

        $teachingGroup->loadMissing('academicGroup:id,name');
        $line = "Hapus kelompok pengajar {$teachingGroup->name} (".($teachingGroup->academicGroup?->name ?? 'Tanpa akademik').')';
        $groupId = $teachingGroup->id;
        $teachingGroup->delete();

        $telegram->groupChanged(
            "teaching:{$groupId}:delete:".substr(sha1($line.now()->format('YmdHis')), 0, 12),
            $line,
            $request->user(),
        );

        return back()->with('success', 'Kelompok pengajar berhasil dihapus.');
    }

    public function syncStudents(Request $request, TeachingGroup $teachingGroup, SyncTeachingGroupStudentsAction $action): RedirectResponse
    {
        $this->ensureAcademicAccess($request, $teachingGroup->academic_group_id);

        $data = $request->validate([
            'student_ids' => ['present', 'array'],
            'student_ids.*' => ['integer', 'exists:students,id'],
        ]);

        $action->handle($teachingGroup, $data['student_ids'], $request->user());

        return back()->with('success', 'Anggota kelompok pengajar berhasil diperbarui.');
    }

    /**
     * @return array<int, int>
     */
    private function allowedAcademicIds(User $user): array
    {
        $ledIds = $user->ledAcademicGroups()->pluck('id')->all();

        return array_values(array_map('intval', $ledIds !== [] ? $ledIds : $user->academicGroupIds()));
    }

    private function ensureAcademicAccess(Request $request, ?int $academicGroupId): void
    {
        $user = $request->user();
        if (! $user || $user->role !== UserRole::Akademik) {
            return;
        }

        abort_unless(
            $academicGroupId !== null && in_array($academicGroupId, $this->allowedAcademicIds($user), true),
            403,
            'Anda tidak memiliki akses untuk mengubah kelompok di akademik ini.',
        );
    }

    /**
     * @return array<int, string>
     */
    private function scheduleLabelsForAcademic(int $academicGroupId): array
    {
        $labels = [];
        $rawSchedules = KbmSchedule::query()
            ->where('academic_group_id', $academicGroupId)
            ->whereNull('teacher_id')
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->get(['id', 'day_of_week', 'start_time', 'end_time']);

        foreach ($rawSchedules->groupBy('day_of_week') as $dayInt => $dayRows) {
            $dayLabel = DayOfWeek::tryFrom((int) $dayInt)?->label() ?? 'Hari '.$dayInt;
            $idx = 0;
            foreach ($dayRows->sortBy('start_time')->values() as $slot) {
                $idx++;
                $labels[(int) $slot->id] = "{$dayLabel} KBM {$idx} ({$slot->timeRange()})";
            }
        }

        return $labels;
    }

    /**
     * @param  array<int, int>  $ids
     * @param  array<int, string>  $catalog
     */
    private function formatScheduleIds(array $ids, array $catalog): string
    {
        $parts = [];
        foreach ($ids as $id) {
            $parts[] = $catalog[$id] ?? "Sesi #{$id}";
        }

        return implode(', ', $parts);
    }

    public function storeAcademicGroup(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
            'code' => ['nullable', 'string', 'max:30'],
            'leader_id' => ['nullable', 'integer', 'exists:users,id'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'promotion_requirements' => ['nullable', 'array'],
            'promotion_requirements.*.key' => ['required', 'string', 'max:80'],
            'promotion_requirements.*.label' => ['required', 'string', 'max:200'],
            'promotion_requirements.*.role' => ['required', 'in:admin,leader'],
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
            'promotion_requirements' => ['nullable', 'array'],
            'promotion_requirements.*.key' => ['required', 'string', 'max:80'],
            'promotion_requirements.*.label' => ['required', 'string', 'max:200'],
            'promotion_requirements.*.role' => ['required', 'in:admin,leader'],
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
