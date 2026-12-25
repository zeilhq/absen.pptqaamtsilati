<?php

namespace App\Services\Ai\Tools;

use App\Enums\StudentStatus;
use App\Enums\ToolKind;
use App\Models\Student;
use App\Models\User;
use App\Services\Ai\ActionProposal;
use App\Services\Ai\ActionResult;
use App\Services\Ai\Contracts\WriteTool;
use DomainException;

final class DataStudentDeleteTool implements WriteTool
{
    public function name(): string
    {
        return 'data.student.delete';
    }

    public function description(): string
    {
        return 'Menonaktifkan/mengarsipkan data anak (bukan hapus permanen). Membutuhkan konfirmasi dan password Admin.';
    }

    public function kind(): ToolKind
    {
        return ToolKind::Write;
    }

    public function parameters(): array
    {
        return [
            'type' => 'object',
            'properties' => ['student_id' => ['type' => 'integer']],
            'required' => ['student_id'],
        ];
    }

    public function propose(array $args): ActionProposal
    {
        $student = Student::query()->find((int) $args['student_id']);
        if (! $student) {
            throw new DomainException('Data anak tidak ditemukan.');
        }

        return new ActionProposal(
            "Nonaktifkan/arsipkan data anak {$student->name}.",
            ['student_id' => $student->id],
            ['before' => ['status' => $student->status->value], 'after' => ['status' => 'inactive']],
        );
    }

    public function execute(array $args, User $admin): ActionResult
    {
        $student = Student::query()->findOrFail((int) $args['student_id']);
        $before = ['id' => $student->id, 'status' => $student->status->value];
        $student->update(['status' => StudentStatus::Inactive]);

        return new ActionResult("Data anak {$student->name} dinonaktifkan/diarsipkan.", $before, ['id' => $student->id, 'status' => 'inactive']);
    }
}
