<?php

namespace App\Services\Ai\Tools;

use App\Enums\ToolKind;
use App\Services\Ai\Contracts\ReadTool;
use App\Services\UnrecordedSessions;
use Carbon\CarbonImmutable;

final class MonitoringUnrecordedTool implements ReadTool
{
    public function __construct(private UnrecordedSessions $unrecorded) {}

    public function name(): string
    {
        return 'monitoring.unrecorded';
    }

    public function description(): string
    {
        return 'Daftar sesi KBM (kelompok pengajar + jadwal efektif) pada suatu tanggal yang belum memiliki absensi santri.';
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
                'date' => ['type' => 'string', 'description' => 'Tanggal format YYYY-MM-DD. Default hari ini.'],
                'only_past_grace' => ['type' => 'boolean', 'description' => 'true = hanya sesi yang sudah lewat batas waktu (default false).'],
            ],
            'required' => [],
        ];
    }

    public function run(array $args): array
    {
        $date = isset($args['date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $args['date'])
            ? CarbonImmutable::parse($args['date'])
            : CarbonImmutable::now();

        $sessions = $this->unrecorded->forDate($date, (bool) ($args['only_past_grace'] ?? false));

        return [
            'date' => $date->toDateString(),
            'unrecorded' => $sessions->map(fn (array $session): array => [
                'teaching_group_id' => $session['group']->id,
                'teaching_group' => $session['group']->name,
                'teacher_id' => $session['teacher']->id,
                'teacher' => $session['teacher']->name,
                'schedule_id' => $session['schedule']->id,
                'time' => $session['schedule']->timeRange(),
                'is_custom' => $session['schedule']->is_custom,
                'students_count' => $session['students_count'],
            ])->values()->all(),
        ];
    }
}
