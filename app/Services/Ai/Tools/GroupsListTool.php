<?php

namespace App\Services\Ai\Tools;

use App\Enums\ToolKind;
use App\Models\AcademicGroup;
use App\Models\TeachingGroup;
use App\Services\Ai\Contracts\ReadTool;

final class GroupsListTool implements ReadTool
{
    public function name(): string
    {
        return 'groups.list';
    }

    public function description(): string
    {
        return 'Daftar kelompok akademik (beserta pengajar & penanda kelompok sendiri) dan kelompok pengajar (beserta pengajar, kelompok akademik, dan jumlah/daftar santri).';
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
                'include_students' => ['type' => 'boolean', 'description' => 'Sertakan daftar santri per kelompok pengajar (default true).'],
            ],
            'required' => [],
        ];
    }

    public function run(array $args): array
    {
        $includeStudents = (bool) ($args['include_students'] ?? true);

        $academic = AcademicGroup::query()
            ->with('teachers')
            ->orderBy('name')
            ->get()
            ->map(fn (AcademicGroup $group): array => [
                'id' => $group->id,
                'name' => $group->name,
                'description' => $group->description,
                'teachers' => $group->teachers->map(fn ($teacher): array => [
                    'id' => $teacher->id,
                    'name' => $teacher->name,
                    'role' => $teacher->role->value,
                    'is_own_group' => (bool) $teacher->pivot->is_own_group,
                ])->values()->all(),
            ])->all();

        $teaching = TeachingGroup::query()
            ->with(['teacher', 'academicGroup', 'students'])
            ->orderBy('name')
            ->get()
            ->map(fn (TeachingGroup $group): array => [
                'id' => $group->id,
                'name' => $group->name,
                'teacher_id' => $group->teacher_id,
                'teacher' => $group->teacher?->name,
                'academic_group_id' => $group->academic_group_id,
                'academic_group' => $group->academicGroup?->name,
                'students_count' => $group->students->count(),
                'students' => $includeStudents
                    ? $group->students->map(fn ($student): array => [
                        'id' => $student->id,
                        'nis' => $student->nis,
                        'name' => $student->name,
                        'status' => $student->status->value,
                    ])->values()->all()
                    : [],
            ])->all();

        return [
            'academic_groups' => $academic,
            'teaching_groups' => $teaching,
        ];
    }
}
