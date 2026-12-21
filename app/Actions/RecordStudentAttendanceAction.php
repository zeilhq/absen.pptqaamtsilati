<?php

namespace App\Actions;

use App\Enums\UserRole;
use App\Models\KbmSchedule;
use App\Models\StudentAttendance;
use App\Models\TeachingGroup;
use App\Models\User;
use App\Services\EffectiveSchedule;
use App\Services\StudentAttendanceRecorder;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class RecordStudentAttendanceAction
{
    public function __construct(
        private StudentAttendanceRecorder $recorder,
        private EffectiveSchedule $effective,
    ) {}

    /**
     * Validate and persist student attendance records for one teaching group session.
     *
     * @param  array<string, mixed>  $input
     * @return Collection<int, StudentAttendance>
     */
    public function handle(array $input, User $actor): Collection
    {
        $data = Validator::make($input, [
            'teaching_group_id' => ['required', 'integer', 'exists:teaching_groups,id'],
            'kbm_schedule_id' => ['required', 'integer', 'exists:kbm_schedules,id'],
            'attendance_date' => ['required', 'date'],
            'records' => ['required', 'array', 'min:1'],
            'records.*.student_id' => ['required', 'integer', 'exists:students,id'],
            'records.*.status' => ['nullable', 'in:hadir,alfa,izin'],
            'records.*.notes' => ['nullable', 'string', 'max:1000'],
            'records.*.setoran' => ['nullable', 'string', 'max:1000'],
        ])->validate();

        $dateString = CarbonImmutable::parse($data['attendance_date'])->toDateString();

        /** @var TeachingGroup $group */
        $group = $this->accessibleGroups($actor, null, $dateString)->with('teacher')->findOrFail((int) $data['teaching_group_id']);
        /** @var KbmSchedule $schedule */
        $schedule = KbmSchedule::query()->findOrFail((int) $data['kbm_schedule_id']);

        $effectiveIds = $group->teacher
            ? $this->effective->forTeacherOnDate($group->teacher, CarbonImmutable::parse($dateString), $group->academic_group_id)->pluck('id')->all()
            : [];

        if (! in_array($schedule->id, $effectiveIds, true)) {
            throw ValidationException::withMessages([
                'kbm_schedule_id' => 'Jadwal yang dipilih tidak berlaku untuk pengajar kelompok ini pada tanggal tersebut.',
            ]);
        }

        if (
            in_array($actor->role, [UserRole::Pengajar, UserRole::Supervisor], true)
            && (int) $group->teacher_id !== $actor->id
            && ! $group->teachers()->where('users.id', $actor->id)->exists()
        ) {
            $hasSubstitution = $group->substitutions()
                ->whereDate('substitution_date', $dateString)
                ->where('substitute_teacher_id', $actor->id)
                ->where(function (Builder $query) use ($schedule): void {
                    $query->whereNull('kbm_schedule_id')
                        ->orWhere('kbm_schedule_id', $schedule->id);
                })
                ->exists();

            if (! $hasSubstitution) {
                throw ValidationException::withMessages([
                    'kbm_schedule_id' => 'Sesi KBM ini bukan bagian dari jadwal pengganti Anda.',
                ]);
            }
        }

        $allowedStudentIds = $group->students()->pluck('students.id')->all();
        $recordStudentIds = collect($data['records'])->pluck('student_id')->map(fn ($id): int => (int) $id)->all();

        if (array_diff($recordStudentIds, $allowedStudentIds) !== []) {
            throw ValidationException::withMessages([
                'records' => 'Terdapat santri yang bukan anggota kelompok ini.',
            ]);
        }

        return $this->recorder->record($group, $schedule, $dateString, $data['records'], $actor);
    }

    /**
     * Query builder for teaching groups accessible to the given actor.
     *
     * @return Builder<TeachingGroup>
     */
    public function accessibleGroups(User $user, ?int $academicGroupId = null, ?string $date = null): Builder
    {
        if ($user->role === UserRole::Admin) {
            return TeachingGroup::query()->when(
                $academicGroupId,
                fn (Builder $query) => $query->where('academic_group_id', $academicGroupId),
            );
        }

        if ($user->role === UserRole::Supervisor) {
            $targetDate = $date ?? CarbonImmutable::today()->toDateString();

            return TeachingGroup::query()->whereHas('substitutions', function (Builder $sub) use ($user, $targetDate): void {
                $sub->whereDate('substitution_date', $targetDate)
                    ->where('substitute_teacher_id', $user->id);
            });
        }

        if ($user->role === UserRole::Pengajar) {
            $targetDate = $date ?? CarbonImmutable::today()->toDateString();

            return TeachingGroup::query()->where(function (Builder $query) use ($user, $targetDate): void {
                $query->where('teacher_id', $user->id)
                    ->orWhereHas('teachers', fn (Builder $sub) => $sub->where('users.id', $user->id))
                    ->orWhereHas('substitutions', function (Builder $sub) use ($user, $targetDate): void {
                        $sub->whereDate('substitution_date', $targetDate)
                            ->where('substitute_teacher_id', $user->id);
                    });
            });
        }

        $groupIds = collect($user->academicGroupIds())
            ->merge($user->ledAcademicGroups()->pluck('id'))
            ->unique()
            ->values()
            ->all();

        return TeachingGroup::query()->where(function (Builder $query) use ($user, $groupIds): void {
            if ($groupIds !== []) {
                $query->whereIn('academic_group_id', $groupIds);
            }
            $query->orWhere('teacher_id', $user->id)
                ->orWhereHas('teachers', fn (Builder $sub) => $sub->where('users.id', $user->id));
        });
    }
}
