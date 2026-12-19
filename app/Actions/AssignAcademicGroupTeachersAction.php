<?php

namespace App\Actions;

use App\Models\AcademicGroup;
use App\Models\AcademicGroupTeacher;
use App\Models\User;
use App\Services\Telegram\TelegramNotifier;

final class AssignAcademicGroupTeachersAction
{
    public function __construct(private TelegramNotifier $telegram) {}

    /**
     * @param  array<int, array{user_id: int|string, is_own_group?: bool}>  $members
     */
    public function handle(AcademicGroup $group, array $members, User $actor): AcademicGroup
    {
        $normalized = [];
        foreach ($members as $member) {
            $userId = (int) ($member['user_id'] ?? 0);
            if ($userId > 0) {
                $normalized[$userId] = (bool) ($member['is_own_group'] ?? false);
            }
        }

        $validIds = User::query()
            ->whereIn('id', array_keys($normalized))
            ->whereIn('role', ['pengajar', 'akademik'])
            ->pluck('id')
            ->all();

        $normalized = array_intersect_key($normalized, array_flip($validIds));

        $before = AcademicGroupTeacher::query()
            ->where('academic_group_id', $group->id)
            ->pluck('teacher_id')
            ->all();

        foreach (array_diff($before, array_keys($normalized)) as $removedId) {
            AcademicGroupTeacher::query()
                ->where('academic_group_id', $group->id)
                ->where('teacher_id', $removedId)
                ->delete();
        }

        foreach ($normalized as $userId => $isOwnGroup) {
            AcademicGroupTeacher::query()->updateOrCreate(
                ['academic_group_id' => $group->id, 'teacher_id' => $userId],
                ['is_own_group' => $isOwnGroup],
            );
        }

        $group->load('teachers');
        $names = $group->teachers->map(fn (User $user): string => $user->name.($user->pivot->is_own_group ? ' (kelompok sendiri)' : ''))->all();
        $line = "Kelompok akademik {$group->name}: ".count($names).' pengajar'.($names !== [] ? ' ('.implode(', ', $names).')' : '');

        $this->telegram->groupChanged(
            "academic:{$group->id}:members:".substr(sha1(json_encode($normalized)), 0, 10),
            $line,
            $actor,
        );

        return $group;
    }
}
