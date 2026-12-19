<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\KbmSchedule;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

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

            $resolved = collect();

            foreach ($academicIds as $academicId) {
                $rows = $byAcademic->get($academicId, collect());
                $override = $rows->where('teacher_id', $teacher->id);
                $resolved = $resolved->merge($override->isNotEmpty() ? $override : $rows->whereNull('teacher_id'));
            }

            if ($resolved->isNotEmpty()) {
                return $resolved->unique('id')->sortBy('start_time')->values();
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
    public function forDate(CarbonInterface $date): array
    {
        return User::query()
            ->active()
            ->where('role', UserRole::Pengajar)
            ->orderBy('name')
            ->get()
            ->map(fn (User $teacher): array => [
                'teacher' => $teacher,
                'schedules' => $this->forTeacherOnDate($teacher, $date)->values(),
            ])
            ->values()
            ->all();
    }
}
