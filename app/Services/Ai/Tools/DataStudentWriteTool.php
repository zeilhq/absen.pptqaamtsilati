<?php

namespace App\Services\Ai\Tools;

use App\Enums\ToolKind;
use App\Models\Student;
use App\Models\User;
use App\Services\Ai\ActionProposal;
use App\Services\Ai\ActionResult;
use App\Services\Ai\Contracts\WriteTool;
use DomainException;

final class DataStudentWriteTool implements WriteTool
{
    public function name(): string
    {
        return 'data.student.write';
    }

    public function description(): string
    {
        return 'Membuat atau mengubah data anak. Perubahan hanya dijalankan setelah konfirmasi dan password Admin.';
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
                'operation' => ['type' => 'string', 'enum' => ['create', 'update']],
                'student_id' => ['type' => 'integer'],
                'nis' => ['type' => 'string'],
                'name' => ['type' => 'string'],
                'birth_place' => ['type' => 'string'],
                'birth_date' => ['type' => 'string'],
                'address' => ['type' => 'string'],
                'parent_name' => ['type' => 'string'],
                'guardian_phone' => ['type' => 'string'],
                'class_level' => ['type' => 'string'],
                'dormitory' => ['type' => 'string'],
                'status' => ['type' => 'string', 'enum' => ['active', 'inactive']],
            ],
            'required' => ['operation'],
        ];
    }

    public function propose(array $args): ActionProposal
    {
        $operation = $args['operation'];
        if ($operation === 'create') {
            if (empty($args['nis']) || empty($args['name'])) {
                throw new DomainException('Pembuatan data anak memerlukan nis dan name.');
            }

            return new ActionProposal(
                "Tambah data anak {$args['name']} (NIS {$args['nis']}).",
                $args,
                ['after' => ['nis' => $args['nis'], 'name' => $args['name']]],
            );
        }

        if (empty($args['student_id'])) {
            throw new DomainException('Perubahan data anak memerlukan student_id.');
        }
        $student = Student::query()->find((int) $args['student_id']);
        if (! $student) {
            throw new DomainException('Data anak tidak ditemukan.');
        }

        $before = ['nis' => $student->nis, 'name' => $student->name, 'status' => $student->status->value];
        $after = array_filter([
            'nis' => $args['nis'] ?? null,
            'name' => $args['name'] ?? null,
            'status' => $args['status'] ?? null,
        ], fn ($value): bool => $value !== null);

        return new ActionProposal("Ubah data anak {$student->name}.", $args, ['before' => $before, 'after' => array_merge($before, $after)]);
    }

    public function execute(array $args, User $admin): ActionResult
    {
        $fields = collect($args)->except(['operation', 'student_id'])->filter(fn ($value): bool => $value !== null && $value !== '')->all();
        if (($args['operation'] ?? null) === 'create') {
            $student = Student::query()->create(array_merge(['status' => 'active'], $fields));

            return new ActionResult("Data anak {$student->name} berhasil ditambahkan.", null, ['id' => $student->id, 'name' => $student->name]);
        }

        $student = Student::query()->findOrFail((int) $args['student_id']);
        $before = ['id' => $student->id, 'nis' => $student->nis, 'name' => $student->name];
        $student->update($fields);

        return new ActionResult("Data anak {$student->name} berhasil diubah.", $before, ['id' => $student->id, 'nis' => $student->nis, 'name' => $student->name]);
    }
}
