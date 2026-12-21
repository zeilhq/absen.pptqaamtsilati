<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\AcademicGroup;
use App\Models\KbmSchedule;
use App\Models\TeacherSubstitution;
use App\Models\TeachingGroup;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SubstitutionController extends Controller
{
    public function index(Request $request): Response
    {
        $rawDate = (string) $request->query('date', '');
        $dateString = preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawDate) === 1
            ? $rawDate
            : CarbonImmutable::today()->toDateString();

        $date = CarbonImmutable::parse($dateString);
        $dayOfWeek = $date->dayOfWeekIso;

        $academics = AcademicGroup::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name']);

        $selectedAcademicId = $request->integer('academic_group_id') ?: null;

        $daySchedules = KbmSchedule::query()
            ->where('day_of_week', $dayOfWeek)
            ->orderBy('start_time')
            ->get(['id', 'academic_group_id', 'teacher_id', 'start_time', 'end_time']);

        $teachingGroups = TeachingGroup::query()
            ->with(['teacher:id,name', 'academicGroup:id,name'])
            ->withCount('students')
            ->when($selectedAcademicId, fn ($q) => $q->where('academic_group_id', $selectedAcademicId))
            ->orderBy('name')
            ->get()
            ->map(function (TeachingGroup $group) use ($daySchedules): array {
                $schedules = $daySchedules
                    ->filter(function (KbmSchedule $s) use ($group): bool {
                        if ($s->teacher_id !== null && $group->teacher_id !== null) {
                            return (int) $s->teacher_id === (int) $group->teacher_id;
                        }

                        return $s->teacher_id === null && (int) $s->academic_group_id === (int) $group->academic_group_id;
                    })
                    ->unique(fn (KbmSchedule $s): string => substr($s->start_time, 0, 5).'-'.substr($s->end_time, 0, 5))
                    ->values()
                    ->map(fn (KbmSchedule $s, int $idx): array => [
                        'id' => $s->id,
                        'label' => 'KBM '.($idx + 1),
                        'time' => $s->timeRange(),
                    ])
                    ->all();

                return [
                    'id' => $group->id,
                    'name' => $group->name,
                    'teacher_id' => $group->teacher_id,
                    'teacher_name' => $group->teacher?->name ?? 'Belum ditentukan',
                    'academic_group_id' => $group->academic_group_id,
                    'academic_group_name' => $group->academicGroup?->name,
                    'students_count' => (int) $group->students_count,
                    'schedules' => $schedules,
                ];
            })
            ->values()
            ->all();

        $teachers = User::query()
            ->whereIn('role', [
                UserRole::Pengajar->value,
                UserRole::Akademik->value,
                UserRole::Supervisor->value,
                UserRole::Admin->value,
            ])
            ->orderBy('name')
            ->get(['id', 'name', 'role'])
            ->map(fn (User $u): array => [
                'id' => $u->id,
                'name' => $u->name,
                'role_label' => $u->role->label(),
            ])
            ->all();

        $substitutions = TeacherSubstitution::query()
            ->with([
                'teachingGroup:id,name,academic_group_id',
                'teachingGroup.academicGroup:id,name',
                'originalTeacher:id,name',
                'substituteTeacher:id,name',
                'schedule:id,start_time,end_time',
            ])
            ->whereDate('substitution_date', $dateString)
            ->when($selectedAcademicId, fn ($q) => $q->whereHas(
                'teachingGroup',
                fn ($gq) => $gq->where('academic_group_id', $selectedAcademicId),
            ))
            ->orderByDesc('id')
            ->get()
            ->map(fn (TeacherSubstitution $sub): array => [
                'id' => $sub->id,
                'substitution_date' => $sub->substitution_date?->toDateString(),
                'teaching_group_id' => $sub->teaching_group_id,
                'teaching_group_name' => $sub->teachingGroup?->name ?? '-',
                'academic_name' => $sub->teachingGroup?->academicGroup?->name ?? '-',
                'original_teacher_id' => $sub->original_teacher_id,
                'original_teacher_name' => $sub->originalTeacher?->name ?? '-',
                'substitute_teacher_id' => $sub->substitute_teacher_id,
                'substitute_teacher_name' => $sub->substituteTeacher?->name ?? '-',
                'kbm_schedule_id' => $sub->kbm_schedule_id,
                'time' => $sub->schedule?->timeRange() ?? 'Semua KBM hari ini',
                'reason' => $sub->reason,
            ])
            ->all();

        $routePrefix = $request->user()?->role === UserRole::Admin
            ? '/admin/substitutions'
            : '/supervisor/substitutions';

        return Inertia::render('shared/Substitutions', [
            'date' => $dateString,
            'routePrefix' => $routePrefix,
            'academics' => $academics->all(),
            'selectedAcademicId' => $selectedAcademicId,
            'teachingGroups' => $teachingGroups,
            'teachers' => $teachers,
            'substitutions' => $substitutions,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'substitution_date' => ['required', 'date'],
            'teaching_group_id' => ['required', 'integer', 'exists:teaching_groups,id'],
            'substitute_teacher_id' => ['required', 'integer', 'exists:users,id'],
            'kbm_schedule_id' => ['nullable', 'integer', 'exists:kbm_schedules,id'],
            'kbm_schedule_ids' => ['nullable', 'array'],
            'kbm_schedule_ids.*' => ['integer', 'exists:kbm_schedules,id'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        /** @var TeachingGroup $group */
        $group = TeachingGroup::query()->findOrFail((int) $data['teaching_group_id']);
        $originalTeacherId = (int) $group->teacher_id;
        $substituteTeacherId = (int) $data['substitute_teacher_id'];

        if ($originalTeacherId === 0) {
            return back()->withErrors([
                'teaching_group_id' => 'Kelompok ini belum memiliki pengajar utama.',
            ]);
        }

        if ($originalTeacherId === $substituteTeacherId) {
            return back()->withErrors([
                'substitute_teacher_id' => 'Pengganti tidak boleh sama dengan pengajar utama.',
            ]);
        }

        $scheduleIds = collect($data['kbm_schedule_ids'] ?? [])
            ->map(fn ($id): int => (int) $id)
            ->filter(fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();

        if ($scheduleIds === [] && isset($data['kbm_schedule_id']) && $data['kbm_schedule_id'] !== '') {
            $scheduleIds = [(int) $data['kbm_schedule_id']];
        }

        $targetScheduleIds = $scheduleIds !== [] ? $scheduleIds : [null];
        $reason = filled($data['reason'] ?? null) ? trim((string) $data['reason']) : null;

        foreach ($targetScheduleIds as $scheduleId) {
            $existing = TeacherSubstitution::query()
                ->whereDate('substitution_date', $data['substitution_date'])
                ->where('teaching_group_id', $group->id)
                ->when(
                    $scheduleId === null,
                    fn ($q) => $q->whereNull('kbm_schedule_id'),
                    fn ($q) => $q->where('kbm_schedule_id', $scheduleId),
                )
                ->first();

            $payload = [
                'substitution_date' => $data['substitution_date'],
                'teaching_group_id' => $group->id,
                'original_teacher_id' => $originalTeacherId,
                'substitute_teacher_id' => $substituteTeacherId,
                'kbm_schedule_id' => $scheduleId,
                'reason' => $reason,
                'created_by' => $request->user()?->id,
            ];

            if ($existing) {
                $existing->update($payload);
            } else {
                TeacherSubstitution::query()->create($payload);
            }
        }

        return back()->with('success', 'Pengajar pengganti berhasil disimpan. Absensi santri kini dapat diisi oleh pengganti.');
    }

    public function destroy(TeacherSubstitution $teacherSubstitution): RedirectResponse
    {
        $teacherSubstitution->delete();

        return back()->with('success', 'Data pengajar pengganti berhasil dihapus.');
    }
}
