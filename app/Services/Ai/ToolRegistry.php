<?php

namespace App\Services\Ai;

use App\Services\Ai\Contracts\AiTool;
use App\Services\Ai\Contracts\WriteTool;
use App\Services\Ai\Tools\AssignAcademicGroupTeachersTool;
use App\Services\Ai\Tools\DataStudentDeleteTool;
use App\Services\Ai\Tools\DataStudentsReadTool;
use App\Services\Ai\Tools\DataStudentWriteTool;
use App\Services\Ai\Tools\DataUserDeleteTool;
use App\Services\Ai\Tools\DataUsersReadTool;
use App\Services\Ai\Tools\DataUserWriteTool;
use App\Services\Ai\Tools\GroupsListTool;
use App\Services\Ai\Tools\LeaveDecideTool;
use App\Services\Ai\Tools\MonitoringUnrecordedTool;
use App\Services\Ai\Tools\ReportPdfUrlTool;
use App\Services\Ai\Tools\ScheduleDeleteTool;
use App\Services\Ai\Tools\ScheduleSaveTool;
use App\Services\Ai\Tools\SchedulesListTool;
use App\Services\Ai\Tools\StatsAttendanceTool;
use App\Services\Ai\Tools\StudentsAlfaTool;
use App\Services\Ai\Tools\StudentSummaryTool;
use App\Services\Ai\Tools\StudentTestSaveTool;
use App\Services\Ai\Tools\SyncTeachingGroupStudentsTool;
use App\Services\Ai\Tools\TeacherLeavesTool;
use InvalidArgumentException;

final class ToolRegistry
{
    /**
     * @var array<int, class-string<AiTool>>
     */
    private const TOOLS = [
        StatsAttendanceTool::class,
        StudentsAlfaTool::class,
        TeacherLeavesTool::class,
        MonitoringUnrecordedTool::class,
        GroupsListTool::class,
        SchedulesListTool::class,
        StudentSummaryTool::class,
        ReportPdfUrlTool::class,
        ScheduleSaveTool::class,
        ScheduleDeleteTool::class,
        SyncTeachingGroupStudentsTool::class,
        AssignAcademicGroupTeachersTool::class,
        LeaveDecideTool::class,
        StudentTestSaveTool::class,
        DataStudentsReadTool::class,
        DataUsersReadTool::class,
        DataStudentWriteTool::class,
        DataStudentDeleteTool::class,
        DataUserWriteTool::class,
        DataUserDeleteTool::class,
    ];

    /**
     * @return array<int, AiTool>
     */
    public function all(): array
    {
        return array_map(fn (string $class): AiTool => app($class), self::TOOLS);
    }

    public function get(string $name): ?AiTool
    {
        foreach ($this->all() as $tool) {
            if ($tool->name() === $name) {
                return $tool;
            }
        }

        return null;
    }

    public function isWrite(string $name): bool
    {
        return $this->get($name) instanceof WriteTool;
    }

    public function label(string $name): string
    {
        return match ($name) {
            'schedule.save' => 'Jadwal KBM — Simpan',
            'schedule.delete' => 'Jadwal KBM — Hapus',
            'teaching_group.sync_students' => 'Kelompok Pengajar — Atur Santri',
            'academic_group.assign_teachers' => 'Kelompok Akademik — Atur Pengajar',
            'leave.decide' => 'Izin Pengajar — ACC / Tolak',
            'student_test.save' => 'Hasil Tes Santri — Simpan',
            'data.students.read' => 'Data Anak — Baca',
            'data.users.read' => 'Data User — Baca',
            'data.student.write' => 'Data Anak — Tulis',
            'data.student.delete' => 'Data Anak — Arsipkan',
            'data.user.write' => 'Data User — Tulis',
            'data.user.delete' => 'Data User — Arsipkan',
            default => $name,
        };
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function definitions(): array
    {
        return array_map(fn (AiTool $tool): array => [
            'type' => 'function',
            'function' => [
                'name' => $tool->name(),
                'description' => $tool->description(),
                'parameters' => $tool->parameters(),
            ],
        ], $this->all());
    }

    /**
     * Validate and normalise tool arguments against the tool's JSON schema.
     *
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    public function validate(AiTool $tool, array $args): array
    {
        $schema = $tool->parameters();
        $properties = $schema['properties'] ?? [];
        $required = $schema['required'] ?? [];
        $errors = [];
        $clean = [];

        foreach ($args as $key => $value) {
            if (! array_key_exists($key, $properties)) {
                $errors[] = "Parameter tidak dikenal: {$key}";
            }
        }

        foreach ($required as $key) {
            if (! array_key_exists($key, $args) || $args[$key] === null || $args[$key] === '') {
                $errors[] = "Parameter wajib tidak diisi: {$key}";
            }
        }

        foreach ($properties as $key => $definition) {
            if (! array_key_exists($key, $args) || $args[$key] === null) {
                continue;
            }

            $value = $args[$key];
            $type = $definition['type'] ?? 'string';

            if ($type === 'integer') {
                if (! is_int($value) && ! (is_string($value) && preg_match('/^-?\d+$/', $value))) {
                    $errors[] = "{$key} harus berupa bilangan bulat";

                    continue;
                }
                $clean[$key] = (int) $value;
            } elseif ($type === 'boolean') {
                if (! is_bool($value)) {
                    $errors[] = "{$key} harus berupa boolean";

                    continue;
                }
                $clean[$key] = $value;
            } elseif ($type === 'string') {
                if (! is_string($value)) {
                    $errors[] = "{$key} harus berupa teks";

                    continue;
                }
                $value = trim($value);
                if (isset($definition['enum']) && ! in_array($value, $definition['enum'], true)) {
                    $errors[] = "{$key} harus salah satu dari: ".implode(', ', $definition['enum']);

                    continue;
                }
                $clean[$key] = $value;
            } elseif ($type === 'array') {
                if (! is_array($value) || ! array_is_list($value)) {
                    $errors[] = "{$key} harus berupa daftar";

                    continue;
                }
                if (($definition['items']['type'] ?? null) === 'integer') {
                    $integers = [];
                    foreach ($value as $item) {
                        if (! is_int($item) && ! (is_string($item) && preg_match('/^-?\d+$/', $item))) {
                            $errors[] = "{$key} harus berisi bilangan bulat";

                            continue 2;
                        }
                        $integers[] = (int) $item;
                    }
                    $clean[$key] = array_values(array_unique($integers));
                } else {
                    $clean[$key] = array_values($value);
                }
            } else {
                $clean[$key] = $value;
            }
        }

        if ($errors !== []) {
            throw new InvalidArgumentException(implode('; ', $errors));
        }

        return $clean;
    }
}
