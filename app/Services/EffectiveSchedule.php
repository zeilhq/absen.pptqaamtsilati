<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\KbmSchedule;
use App\Models\TeacherKbmSession;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

final class EffectiveSchedule
{
    /**
     * Effective schedule for one teacher on a date. A teacher-specific row within an
     * academic replaces that academic's rows on the same weekday; unrelated academics
     * are resolved independently. Untied legacy rows remain a fallback.
     *
     * @return Collection<int, KbmSchedule>
     */
    public function forTeacherOnDate(User $teacher, CarbonInterface $date, ?int $academicGroupId = null): Collection
    {
        $day = $date->dayOfWeekIso;

        $academicIds = $academicGroupId !== null
            ? [$academicGroupId]
            : $teacher->teachingGroups()
                ->whereNotNull('academic_group_id')
                ->pluck('academic_group_id')
                ->merge($teacher->teachingGroupsViaPivot()
                    ->whereNotNull('academic_group_id')
                    ->pluck('academic_group_id'))
                ->merge($teacher->academicGroups()->pluck('academic_groups.id'))
                ->unique()
                ->values()
                ->all();

        if ($academicIds !== []) {
            $byAcademic = KbmSchedule::query()
                ->with('academicGroup')
                ->whereIn('academic_group_id', $academicIds)
                ->where('day_of_week', $day)
                ->where(fn ($query) => $query->whereNull('teacher_id')->orWhere('teacher_id', $teacher->id))
                ->orderBy('start_time')
                ->get()
                ->groupBy('academic_group_id');

            $customSessions = Schema::hasTable('teacher_kbm_sessions')
                ? TeacherKbmSession::query()
                    ->where('teacher_id', $teacher->id)
                    ->whereIn('academic_group_id', $academicIds)
                    ->get()
                    ->keyBy('academic_group_id')
                : collect();

            $resolved = collect();

            foreach ($academicIds as $academicId) {
                $rows = $byAcademic->get($academicId, collect());
                $academicRows = $rows->whereNull('teacher_id');
                $override = $rows->where('teacher_id', $teacher->id);
                $selected = $academicRows->isNotEmpty() ? $academicRows : $override;

                /** @var TeacherKbmSession|null $preference */
                $preference = $customSessions->get($academicId);
                if ($preference !== null) {
                    $allowedIds = array_map('intval', $preference->kbm_schedule_ids ?? []);
                    $allowedSlots = $allowedIds === []
                        ? []
                        : KbmSchedule::query()
                            ->whereIn('id', $allowedIds)
                            ->where('day_of_week', $day)
                            ->get(['start_time', 'end_time'])
                            ->map(fn (KbmSchedule $s): string => substr($s->start_time, 0, 5).'-'.substr($s->end_time, 0, 5))
                            ->unique()
                            ->all();

                    $selected = $selected->filter(function (KbmSchedule $s) use ($allowedIds, $allowedSlots): bool {
                        if (in_array((int) $s->id, $allowedIds, true)) {
                            return true;
                        }

                        return in_array(substr($s->start_time, 0, 5).'-'.substr($s->end_time, 0, 5), $allowedSlots, true);
                    });
                }

                $resolved = $resolved->merge($selected);
            }

            if ($resolved->isNotEmpty()) {
                return $resolved
                    ->unique(fn (KbmSchedule $s): string => $s->academic_group_id.'|'.substr($s->start_time, 0, 5).'-'.substr($s->end_time, 0, 5))
                    ->sortBy('start_time')
                    ->values();
            }

            if ($academicGroupId !== null || $customSessions->isNotEmpty()) {
                return collect();
            }
        }

        $custom = KbmSchedule::query()
            ->with('academicGroup')
            ->whereNull('academic_group_id')
            ->where('teacher_id', $teacher->id)
            ->where('day_of_week', $day)
            ->orderBy('start_time')
            ->get();

        if ($custom->isNotEmpty()) {
            return $custom;
        }

        return KbmSchedule::query()
            ->with('academicGroup')
            ->whereNull('teacher_id')
            ->whereNull('academic_group_id')
            ->where('day_of_week', $day)
            ->orderBy('start_time')
            ->get();
    }

    /**
     * Effective schedules for every active teacher on a date.
     *
     * @return array<int, array{teacher: User, schedules: Collection<int, KbmSchedule>}>
     */
    public function forDate(CarbonInterface $date, ?int $academicGroupId = null): array
    {
        return User::query()
            ->active()
            ->where(function ($query): void {
                $query->where('role', UserRole::Pengajar)
                    ->orWhereHas('teachingGroups')
                    ->orWhereHas('teachingGroupsViaPivot');
            })
            ->orderBy('name')
            ->get()
            ->filter(fn (User $teacher): bool => $teacher->teachingGroups()->exists()
                || $teacher->teachingGroupsViaPivot()->exists()
                || $teacher->role === UserRole::Pengajar)
            ->map(fn (User $teacher): array => [
                'teacher' => $teacher,
                'schedules' => $this->forTeacherOnDate($teacher, $date, $academicGroupId)->values(),
            ])
            ->values()
            ->all();
    }
}
