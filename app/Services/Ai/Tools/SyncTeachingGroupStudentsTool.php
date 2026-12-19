<?php

namespace App\Services\Ai\Tools;

use App\Actions\SyncTeachingGroupStudentsAction;
use App\Enums\ToolKind;
use App\Models\Student;
use App\Models\TeachingGroup;
use App\Models\User;
use App\Services\Ai\ActionProposal;
use App\Services\Ai\ActionResult;
use App\Services\Ai\Contracts\WriteTool;
use DomainException;

final class SyncTeachingGroupStudentsTool implements WriteTool
{
    public function __construct(private SyncTeachingGroupStudentsAction $action) {}

    public function name(): string
    {
        return 'teaching_group.sync_students';
    }

    public function description(): string
    {
        return 'Usulkan penetapan daftar santri sebuah kelompok pengajar (daftar baru menggantikan seluruh anggota lama). Hanya usulan; eksekusi setelah konfirmasi Admin.';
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
                'teaching_group_id' => ['type' => 'integer'],
                'student_ids' => ['type' => 'array', 'items' => ['type' => 'integer'], 'description' => 'Daftar lengkap ID santri anggota kelompok.'],
            ],
            'required' => ['teaching_group_id', 'student_ids'],
        ];
    }

    public function propose(array $args): ActionProposal
    {
        $group = TeachingGroup::query()->with('students')->find((int) ($args['teaching_group_id'] ?? 0));

        if (! $group) {
            throw new DomainException("Kelompok pengajar dengan ID {$args['teaching_group_id']} tidak ditemukan.");
        }

        $ids = array_values(array_unique(array_map('intval', $args['student_ids'] ?? [])));
        $valid = Student::query()->whereIn('id', $ids)->pluck('id')->all();

        if (count($valid) !== count($ids)) {
            $missing = array_diff($ids, $valid);

            throw new DomainException('ID santri tidak ditemukan: '.implode(', ', $missing));
        }

        $beforeIds = $group->students->pluck('id')->all();
        $added = Student::query()->whereIn('id', array_diff($ids, $beforeIds))->pluck('name')->all();
        $removed = Student::query()->whereIn('id', array_diff($beforeIds, $ids))->pluck('name')->all();

        $summary = "Atur santri kelompok pengajar {$group->name}: ".count($beforeIds).' → '.count($ids).' santri';
        $details = [];
        if ($added !== []) {
            $details[] = 'tambah: '.implode(', ', $added);
        }
        if ($removed !== []) {
            $details[] = 'hapus: '.implode(', ', $removed);
        }
        if ($details !== []) {
            $summary .= ' ('.implode('; ', $details).')';
        }

        $beforeNames = $group->students->pluck('name')->values()->all();
        $afterNames = Student::query()->whereIn('id', $ids)->orderBy('name')->pluck('name')->all();

        $preview = [
            'before' => [
                'Jumlah santri' => count($beforeIds),
                'Anggota' => $beforeNames !== [] ? implode(', ', $beforeNames) : '-',
            ],
            'after' => [
                'Jumlah santri' => count($ids),
                'Anggota' => $afterNames !== [] ? implode(', ', $afterNames) : '-',
            ],
        ];

        return new ActionProposal($summary, [
            'teaching_group_id' => $group->id,
            'student_ids' => $ids,
        ], $preview);
    }

    public function execute(array $args, User $admin): ActionResult
    {
        $group = TeachingGroup::query()->with('students')->find((int) ($args['teaching_group_id'] ?? 0));

        if (! $group) {
            throw new DomainException('Kelompok pengajar tidak ditemukan.');
        }

        $before = ['student_ids' => $group->students->pluck('id')->all()];
        $updated = $this->action->handle($group, $args['student_ids'] ?? [], $admin);
        $after = ['student_ids' => $updated->students->pluck('id')->all()];

        return new ActionResult(
            "Kelompok {$updated->name} kini berisi ".count($after['student_ids']).' santri.',
            $before,
            $after,
        );
    }
}
