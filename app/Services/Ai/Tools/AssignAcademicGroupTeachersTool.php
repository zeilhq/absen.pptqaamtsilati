<?php

namespace App\Services\Ai\Tools;

use App\Actions\AssignAcademicGroupTeachersAction;
use App\Enums\ToolKind;
use App\Models\AcademicGroup;
use App\Models\AcademicGroupTeacher;
use App\Models\User;
use App\Services\Ai\ActionProposal;
use App\Services\Ai\ActionResult;
use App\Services\Ai\Contracts\WriteTool;
use DomainException;

final class AssignAcademicGroupTeachersTool implements WriteTool
{
    public function __construct(private AssignAcademicGroupTeachersAction $action) {}

    public function name(): string
    {
        return 'academic_group.assign_teachers';
    }

    public function description(): string
    {
        return 'Usulkan penetapan pengajar anggota sebuah kelompok akademik. teacher_ids = seluruh anggota, own_teacher_ids = anggota yang ditandai kelompok sendiri (is_own_group). Hanya usulan; eksekusi setelah konfirmasi Admin.';
    }

    public function kind(): ToolKind
    {
        return ToolKind::Write;
    }

    public function parameters(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'academic_group_id' => ['type' => 'integer'],
                'teacher_ids' => ['type' => 'array', 'items' => ['type' => 'integer'], 'description' => 'Daftar lengkap ID pengajar anggota kelompok akademik.'],
                'own_teacher_ids' => ['type' => 'array', 'items' => ['type' => 'integer'], 'description' => 'Subset dari teacher_ids yang ditandai sebagai kelompok sendiri.'],
            ],
            'required' => ['academic_group_id', 'teacher_ids'],
        ];
    }

    public function propose(array $args): ActionProposal
    {
        $group = AcademicGroup::query()->with('teachers')->find((int) ($args['academic_group_id'] ?? 0));

        if (! $group) {
            throw new DomainException("Kelompok akademik dengan ID {$args['academic_group_id']} tidak ditemukan.");
        }

        $teacherIds = array_values(array_unique(array_map('intval', $args['teacher_ids'] ?? [])));
        $ownIds = array_values(array_unique(array_map('intval', $args['own_teacher_ids'] ?? [])));

        if (array_diff($ownIds, $teacherIds) !== []) {
            throw new DomainException('own_teacher_ids harus merupakan bagian dari teacher_ids.');
        }

        $valid = User::query()
            ->whereIn('id', $teacherIds)
            ->whereIn('role', ['pengajar', 'akademik'])
            ->pluck('id')
            ->all();

        if (count($valid) !== count($teacherIds)) {
            $missing = array_diff($teacherIds, $valid);

            throw new DomainException('ID pengajar tidak valid/tidak ditemukan: '.implode(', ', $missing));
        }

        $before = $group->teachers->mapWithKeys(fn (User $t): array => [$t->id => (bool) $t->pivot->is_own_group])->all();
        $after = [];
        foreach ($teacherIds as $id) {
            $after[$id] = in_array($id, $ownIds, true);
        }

        $names = User::query()->whereIn('id', $teacherIds)->orderBy('name')->get()
            ->map(fn (User $u): string => $u->name.($after[$u->id] ? ' (kelompok sendiri)' : ''))
            ->all();

        $summary = "Atur pengajar kelompok akademik {$group->name}: ".count($teacherIds).' pengajar'
            .($names !== [] ? ' ('.implode(', ', $names).')' : '');

        $formatMembers = function (array $map): string {
            $names = User::query()->whereIn('id', array_keys($map))->orderBy('name')->get()
                ->map(fn (User $u): string => $u->name.((bool) ($map[$u->id] ?? false) ? ' (kelompok sendiri)' : ''))
                ->all();

            return $names !== [] ? implode(', ', $names) : '-';
        };

        $preview = [
            'before' => [
                'Jumlah pengajar' => count($before),
                'Anggota' => $formatMembers($before),
            ],
            'after' => [
                'Jumlah pengajar' => count($after),
                'Anggota' => $formatMembers($after),
            ],
        ];

        return new ActionProposal($summary, [
            'academic_group_id' => $group->id,
            'teacher_ids' => $teacherIds,
            'own_teacher_ids' => $ownIds,
        ], $preview);
    }

    public function execute(array $args, User $admin): ActionResult
    {
        $group = AcademicGroup::query()->find((int) ($args['academic_group_id'] ?? 0));

        if (! $group) {
            throw new DomainException('Kelompok akademik tidak ditemukan.');
        }

        $before = AcademicGroupTeacher::query()
            ->where('academic_group_id', $group->id)
            ->get()
            ->mapWithKeys(fn (AcademicGroupTeacher $m): array => [$m->teacher_id => (bool) $m->is_own_group])
            ->all();

        $ownIds = $args['own_teacher_ids'] ?? [];
        $members = array_map(
            fn (int $id): array => ['user_id' => $id, 'is_own_group' => in_array($id, $ownIds, true)],
            $args['teacher_ids'] ?? [],
        );

        $updated = $this->action->handle($group, $members, $admin);

        $after = $updated->teachers
            ->mapWithKeys(fn (User $t): array => [$t->id => (bool) $t->pivot->is_own_group])
            ->all();

        return new ActionResult(
            "Kelompok akademik {$updated->name} kini memiliki ".count($after).' pengajar.',
            ['members' => $before],
            ['members' => $after],
        );
    }
}
