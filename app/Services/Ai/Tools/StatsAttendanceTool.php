<?php

namespace App\Services\Ai\Tools;

use App\Enums\ToolKind;
use App\Models\Student;
use App\Models\TeachingGroup;
use App\Models\User;
use App\Services\Ai\Contracts\ReadTool;
use App\Services\AttendanceStatistics;
use App\Support\Period;

final class StatsAttendanceTool implements ReadTool
{
    public function __construct(private AttendanceStatistics $stats) {}

    public function name(): string
    {
        return 'stats.attendance';
    }

    public function description(): string
    {
        return 'Hitung statistik kehadiran santri atau pengajar (hadir, alfa, izin, persentase, tren) untuk periode bulanan atau tahunan. Selalu pakai tool ini untuk angka statistik.';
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
                'scope' => ['type' => 'string', 'enum' => ['students', 'teachers'], 'description' => 'students = kehadiran santri, teachers = kehadiran pengajar (hanya disetujui).'],
                'period' => ['type' => 'string', 'enum' => ['monthly', 'yearly']],
                'month' => ['type' => 'integer', 'description' => 'Bulan 1-12 (untuk period=monthly).'],
                'year' => ['type' => 'integer', 'description' => 'Tahun 4 digit.'],
                'teaching_group_id' => ['type' => 'integer', 'description' => 'Opsional, filter santri pada kelompok pengajar tertentu.'],
                'teacher_id' => ['type' => 'integer', 'description' => 'Opsional, filter pada satu pengajar.'],
            ],
            'required' => ['scope', 'period'],
        ];
    }

    public function run(array $args): array
    {
        $now = now();
        $period = ($args['period'] ?? 'monthly') === 'yearly'
            ? Period::year((int) ($args['year'] ?? $now->year))
            : Period::month((int) ($args['month'] ?? $now->month), (int) ($args['year'] ?? $now->year));

        if ($args['scope'] === 'teachers') {
            $teacherIds = isset($args['teacher_id'])
                ? [(int) $args['teacher_id']]
                : User::query()->where('role', 'pengajar')->pluck('id')->all();

            $result = $this->stats->teachers($teacherIds, $period);
            $result['scope'] = 'teachers';
            $result['teacher_name'] = isset($args['teacher_id'])
                ? User::query()->find((int) $args['teacher_id'])?->name
                : 'Semua pengajar';

            return $result;
        }

        $studentQuery = Student::query();

        if (isset($args['teaching_group_id'])) {
            $studentQuery->whereHas('teachingGroups', fn ($q) => $q->where('teaching_groups.id', (int) $args['teaching_group_id']));
        }

        if (isset($args['teacher_id'])) {
            $groupIds = TeachingGroup::query()->where('teacher_id', (int) $args['teacher_id'])->pluck('id')->all();
            $studentQuery->whereHas('teachingGroups', fn ($q) => $q->whereIn('teaching_groups.id', $groupIds));
        }

        $result = $this->stats->students($studentQuery->pluck('id')->all(), $period);
        $result['scope'] = 'students';

        return $result;
    }
}
