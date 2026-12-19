<?php

namespace App\Services\Ai\Tools;

use App\Enums\ToolKind;
use App\Models\AcademicGroup;
use App\Models\AcademicLevel;
use App\Models\Student;
use App\Models\StudentTest;
use App\Models\TeachingGroup;
use App\Models\User;
use App\Services\Ai\ActionProposal;
use App\Services\Ai\ActionResult;
use App\Services\Ai\Contracts\WriteTool;
use DomainException;

final class StudentTestSaveTool implements WriteTool
{
    public function name(): string
    {
        return 'student_test.save';
    }

    public function description(): string
    {
        return 'Usulkan pencatatan hasil tes santri (lulus/gagal/her). Nama tes yang sama untuk santri yang sama otomatis mendapat nomor Tes ke-2, ke-3, dst. Hanya usulan; eksekusi setelah konfirmasi Admin.';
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
                'student_id' => ['type' => 'integer'],
                'academic_group_id' => ['type' => 'integer'],
                'academic_level_id' => ['type' => 'integer'],
                'teaching_group_id' => ['type' => 'integer'],
                'test_name' => ['type' => 'string'],
                'stage' => ['type' => 'string'],
                'score' => ['type' => 'string'],
                'result' => ['type' => 'string', 'enum' => ['lulus', 'gagal', 'her']],
                'notes' => ['type' => 'string'],
                'test_date' => ['type' => 'string', 'description' => 'Format YYYY-MM-DD.'],
            ],
            'required' => ['student_id', 'academic_group_id', 'test_name', 'result', 'test_date'],
        ];
    }

    public function propose(array $args): ActionProposal
    {
        $student = Student::query()->find((int) ($args['student_id'] ?? 0));

        if (! $student) {
            throw new DomainException("Santri dengan ID {$args['student_id']} tidak ditemukan.");
        }

        $academic = AcademicGroup::query()->find((int) ($args['academic_group_id'] ?? 0));

        if (! $academic) {
            throw new DomainException("Akademik dengan ID {$args['academic_group_id']} tidak ditemukan.");
        }

        $date = (string) ($args['test_date'] ?? '');
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1) {
            throw new DomainException('test_date harus berformat YYYY-MM-DD.');
        }

        $levelId = isset($args['academic_level_id']) ? (int) $args['academic_level_id'] : null;
        if ($levelId && ! AcademicLevel::query()->whereKey($levelId)->where('academic_group_id', $academic->id)->exists()) {
            throw new DomainException('Level akademik tidak ditemukan pada akademik tersebut.');
        }

        $group = null;
        if (isset($args['teaching_group_id'])) {
            $group = TeachingGroup::query()->find((int) $args['teaching_group_id']);
            if (! $group) {
                throw new DomainException("Kelompok pengajar dengan ID {$args['teaching_group_id']} tidak ditemukan.");
            }
        }

        $lastAttempt = (int) StudentTest::query()
            ->where('student_id', $student->id)
            ->where('test_name', $args['test_name'])
            ->max('attempt_number');

        $attempt = $lastAttempt + 1;

        $normalized = [
            'student_id' => $student->id,
            'academic_group_id' => $academic->id,
            'academic_level_id' => $levelId,
            'teaching_group_id' => $group?->id,
            'test_name' => (string) $args['test_name'],
            'stage' => isset($args['stage']) ? (string) $args['stage'] : null,
            'score' => isset($args['score']) ? (string) $args['score'] : null,
            'result' => (string) $args['result'],
            'notes' => isset($args['notes']) ? (string) $args['notes'] : null,
            'test_date' => $date,
        ];

        $resultLabel = match ($normalized['result']) {
            'lulus' => 'Lulus',
            'gagal' => 'Gagal',
            'her' => 'HER',
            default => ucfirst($normalized['result']),
        };

        $summary = "Simpan hasil tes {$student->name}: {$normalized['test_name']} (Tes ke-{$attempt}) — {$resultLabel}, {$date}";

        $preview = [
            'before' => [
                'Santri' => $student->name,
                'Nama tes' => $normalized['test_name'],
                'Jumlah percobaan sebelumnya' => $lastAttempt,
            ],
            'after' => [
                'Santri' => $student->name,
                'Akademik' => $academic->name,
                'Nama tes' => $normalized['test_name'],
                'Tes ke' => $attempt,
                'Tanggal' => $date,
                'Nilai' => $normalized['score'] ?? '-',
                'Hasil' => $resultLabel,
            ],
        ];

        return new ActionProposal($summary, $normalized, $preview);
    }

    public function execute(array $args, User $admin): ActionResult
    {
        $lastAttempt = (int) StudentTest::query()
            ->where('student_id', (int) $args['student_id'])
            ->where('test_name', (string) $args['test_name'])
            ->max('attempt_number');

        $test = StudentTest::query()->create([
            'student_id' => (int) $args['student_id'],
            'academic_group_id' => (int) $args['academic_group_id'],
            'academic_level_id' => $args['academic_level_id'] ?? null,
            'teaching_group_id' => $args['teaching_group_id'] ?? null,
            'test_name' => (string) $args['test_name'],
            'stage' => $args['stage'] ?? null,
            'score' => $args['score'] ?? null,
            'result' => (string) $args['result'],
            'attempt_number' => $lastAttempt + 1,
            'notes' => $args['notes'] ?? null,
            'test_date' => (string) $args['test_date'],
            'created_by' => $admin->id,
        ]);

        return new ActionResult(
            "Hasil tes {$test->test_name} (Tes ke-{$test->attempt_number}) berhasil disimpan.",
            ['attempt_number' => $lastAttempt],
            ['id' => $test->id, 'attempt_number' => $test->attempt_number, 'result' => $test->result],
        );
    }
}
