<?php

namespace App\Services\Ai\Tools;

use App\Enums\ToolKind;
use App\Models\Student;
use App\Services\Ai\AiDataAccess;
use App\Services\Ai\Contracts\ReadTool;

final class DataStudentsReadTool implements ReadTool
{
    public function __construct(private AiDataAccess $access) {}

    public function name(): string
    {
        return 'data.students.read';
    }

    public function description(): string
    {
        return 'Membaca data anak setelah akses password Admin aktif. Dapat mencari berdasarkan nama/NIS atau menampilkan daftar.';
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
                'query' => ['type' => 'string'],
                'limit' => ['type' => 'integer'],
            ],
            'required' => [],
        ];
    }

    public function run(array $args): array
    {
        $this->access->ensureAuthorized();
        $limit = min(max((int) ($args['limit'] ?? 25), 1), 100);

        $students = Student::query()
            ->when(isset($args['query']) && $args['query'] !== '', function ($query) use ($args): void {
                $query->where('name', 'like', '%'.$args['query'].'%')
                    ->orWhere('nis', 'like', '%'.$args['query'].'%');
            })
            ->orderBy('name')
            ->limit($limit)
            ->get(['id', 'nis', 'name', 'status', 'birth_place', 'birth_date', 'address', 'parent_name', 'guardian_phone', 'class_level', 'dormitory'])
            ->map(fn (Student $student): array => [
                'id' => $student->id,
                'nis' => $student->nis,
                'name' => $student->name,
                'status' => $student->status->value,
                'birth_place' => $student->birth_place,
                'birth_date' => $student->birth_date?->toDateString(),
                'address' => $student->address,
                'parent_name' => $student->parent_name,
                'guardian_phone' => $student->guardian_phone,
                'class_level' => $student->class_level,
                'dormitory' => $student->dormitory,
            ])
            ->all();

        return ['count' => count($students), 'students' => $students];
    }
}
