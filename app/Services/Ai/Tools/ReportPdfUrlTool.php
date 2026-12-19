<?php

namespace App\Services\Ai\Tools;

use App\Enums\ToolKind;
use App\Models\Student;
use App\Services\Ai\Contracts\ReadTool;
use App\Support\Period;

final class ReportPdfUrlTool implements ReadTool
{
    public function name(): string
    {
        return 'report.pdf_url';
    }

    public function description(): string
    {
        return 'Buat tautan unduh laporan PDF kehadiran seorang santri (Admin dapat mengakses semua santri). Kembalikan URL siap pakai; jangan mengarang URL sendiri.';
    }

    public function kind(): ToolKind
    {
        return ToolKind::Read;
    }

    public function parameters(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'student_id' => ['type' => 'integer', 'description' => 'ID santri (boleh didapat dari student.summary).'],
                'period' => ['type' => 'string', 'enum' => ['monthly', 'yearly']],
                'month' => ['type' => 'integer'],
                'year' => ['type' => 'integer'],
            ],
            'required' => ['student_id', 'period'],
        ];
    }

    public function run(array $args): array
    {
        $student = Student::query()->find((int) $args['student_id']);

        if (! $student) {
            return ['found' => false, 'message' => 'Santri tidak ditemukan.'];
        }

        $now = now();
        $period = ($args['period'] ?? 'monthly') === 'yearly'
            ? Period::year((int) ($args['year'] ?? $now->year))
            : Period::month((int) ($args['month'] ?? $now->month), (int) ($args['year'] ?? $now->year));

        return [
            'found' => true,
            'student' => ['id' => $student->id, 'nis' => $student->nis, 'name' => $student->name],
            'period' => $period->label(),
            'url' => route('reports.student-pdf', [
                'student' => $student->id,
                'period' => $period->mode,
                'month' => $period->month,
                'year' => $period->year,
            ]),
        ];
    }
}
