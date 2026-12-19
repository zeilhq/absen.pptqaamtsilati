<?php

namespace App\Services;

use App\Enums\StudentStatus;
use App\Models\KbmSchedule;
use App\Models\StudentAttendance;
use App\Models\TeachingGroup;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

final class UnrecordedSessions
{
    public function __construct(private EffectiveSchedule $effective) {}

    /**
     * KBM sessions that have no student attendance recorded for the given date.
     *
     * @return Collection<int, array{group: TeachingGroup, teacher: User, schedule: KbmSchedule, students_count: int}>
     */
    public function forDate(CarbonInterface $date, bool $onlyPastGrace = false): Collection
    {
        $groups = TeachingGroup::query()
            ->with('teacher')
            ->withCount(['students as active_students_count' => fn ($query) => $query->where('status', StudentStatus::Active)])
            ->orderBy('name')
            ->get();

        $results = collect();

        foreach ($groups as $group) {
            $teacher = $group->teacher;

            if (! $teacher || ! $teacher->is_active || $group->active_students_count === 0) {
                continue;
            }

            foreach ($this->effective->forTeacherOnDate($teacher, $date, $group->academic_group_id) as $schedule) {
                if ($onlyPastGrace) {
                    $endsAt = CarbonImmutable::parse($date->toDateString().' '.$schedule->end_time)
                        ->addMinutes((int) config('services.whatsapp.unrecorded.grace_minutes', 15));

                    if (now()->lt($endsAt)) {
                        continue;
                    }
                }

                $hasRecord = StudentAttendance::query()
                    ->where('teaching_group_id', $group->id)
                    ->where('kbm_schedule_id', $schedule->id)
                    ->whereDate('attendance_date', $date->toDateString())
                    ->exists();

                if (! $hasRecord) {
                    $results->push([
                        'group' => $group,
                        'teacher' => $teacher,
                        'schedule' => $schedule,
                        'students_count' => $group->active_students_count,
                    ]);
                }
            }
        }

        return $results;
    }
}
