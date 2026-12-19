<?php

namespace App\Actions;

use App\Models\Student;
use App\Models\TeachingGroup;
use App\Models\User;
use App\Services\Telegram\TelegramNotifier;

final class SyncTeachingGroupStudentsAction
{
    public function __construct(private TelegramNotifier $telegram) {}

    /**
     * @param  array<int, int|string>  $studentIds
     */
    public function handle(TeachingGroup $group, array $studentIds, User $actor): TeachingGroup
    {
        $next = Student::query()->whereIn('id', $studentIds)->pluck('id')->all();
        sort($next);

        $before = $group->students()->pluck('students.id')->all();
        sort($before);

        $group->students()->sync($next);
        $group->load('students');

        $addedIds = array_values(array_diff($next, $before));
        if ($addedIds !== [] && ($group->academic_group_id || $group->academic_level_id)) {
            Student::query()->whereIn('id', $addedIds)->update(array_filter([
                'current_academic_group_id' => $group->academic_group_id,
                'current_level_id' => $group->academic_level_id,
            ]));
        }

        $added = Student::query()->whereIn('id', array_diff($next, $before))->pluck('name')->all();
        $removed = Student::query()->whereIn('id', array_diff($before, $next))->pluck('name')->all();

        $parts = [];
        if ($added !== []) {
            $parts[] = 'tambah: '.implode(', ', $added);
        }
        if ($removed !== []) {
            $parts[] = 'hapus: '.implode(', ', $removed);
        }

        $line = "Kelompok pengajar {$group->name}: ".count($before).' → '.count($next).' santri'.($parts !== [] ? ' ('.implode('; ', $parts).')' : '');

        $this->telegram->groupChanged(
            "teaching:{$group->id}:sync:".substr(sha1(json_encode($next)), 0, 10),
            $line,
            $actor,
        );

        return $group;
    }
}
