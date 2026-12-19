<?php

namespace App\Services;

use App\Enums\ApprovalStatus;
use App\Models\StudentAttendance;
use App\Models\TeacherAttendance;
use App\Support\Period;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

final class AttendanceStatistics
{
    /**
     * @param  iterable<int|string>  $studentIds
     * @return array<string, mixed>
     */
    public function students(iterable $studentIds, Period $period): array
    {
        $ids = collect($studentIds)->map(fn ($id): int => (int) $id)->unique()->values();

        $query = StudentAttendance::query()
            ->whereIn('student_id', $ids->isEmpty() ? [0] : $ids->all())
            ->whereBetween('attendance_date', [$period->startBound(), $period->endBound()]);

        return $this->build($query, $period);
    }

    /**
     * @param  iterable<int|string>  $teacherIds
     * @return array<string, mixed>
     */
    public function teachers(iterable $teacherIds, Period $period): array
    {
        $ids = collect($teacherIds)->map(fn ($id): int => (int) $id)->unique()->values();

        $query = TeacherAttendance::query()
            ->whereIn('teacher_id', $ids->isEmpty() ? [0] : $ids->all())
            ->where('approval_status', ApprovalStatus::Approved)
            ->whereBetween('attendance_date', [$period->startBound(), $period->endBound()]);

        return $this->build($query, $period);
    }

    /**
     * @return array<string, mixed>
     */
    public function empty(Period $period): array
    {
        return $this->build(StudentAttendance::query()->whereRaw('1 = 0'), $period);
    }

    /**
     * @param  Builder<StudentAttendance|TeacherAttendance>  $query
     * @return array<string, mixed>
     */
    private function build(Builder $query, Period $period): array
    {
        $rows = $query
            ->selectRaw('attendance_date, status, count(*) as aggregate')
            ->groupBy('attendance_date', 'status')
            ->get();

        $summary = ['hadir' => 0, 'alfa' => 0, 'izin' => 0];
        $trend = [];

        foreach ($period->buckets() as $bucket) {
            $trend[$bucket['key']] = [
                'key' => $bucket['key'],
                'label' => $bucket['label'],
                'hadir' => 0,
                'alfa' => 0,
                'izin' => 0,
            ];
        }

        foreach ($rows as $row) {
            $status = $row->status?->value;
            if (! is_string($status) || ! array_key_exists($status, $summary)) {
                continue;
            }

            $count = (int) $row->aggregate;
            $summary[$status] += $count;

            $bucketKey = $period->bucketKey((string) $row->getRawOriginal('attendance_date'));
            if (isset($trend[$bucketKey])) {
                $trend[$bucketKey][$status] += $count;
            }
        }

        $total = array_sum($summary);
        $percentage = fn (int $value): float => $total > 0 ? round($value / $total * 100, 1) : 0.0;

        return [
            'label' => $period->label(),
            'summary' => [
                'hadir' => $summary['hadir'],
                'alfa' => $summary['alfa'],
                'izin' => $summary['izin'],
                'total' => $total,
                'hadir_percentage' => $percentage($summary['hadir']),
                'alfa_percentage' => $percentage($summary['alfa']),
                'izin_percentage' => $percentage($summary['izin']),
            ],
            'trend' => array_values($trend),
        ];
    }

    /**
     * Counts per month for a full year (used by yearly PDF recap).
     *
     * @return array<int, array{hadir: int, alfa: int, izin: int}>
     */
    public function monthlyBreakdownForStudent(int $studentId, int $year): array
    {
        $months = [];
        foreach (range(1, 12) as $month) {
            $months[$month] = ['hadir' => 0, 'alfa' => 0, 'izin' => 0];
        }

        $start = CarbonImmutable::create($year, 1, 1)->startOfDay();
        $end = CarbonImmutable::create($year, 12, 31)->endOfDay();

        $rows = StudentAttendance::query()
            ->where('student_id', $studentId)
            ->whereBetween('attendance_date', [$start->toDateString().' 00:00:00', $end->toDateString().' 23:59:59'])
            ->selectRaw('attendance_date, status, count(*) as aggregate')
            ->groupBy('attendance_date', 'status')
            ->get();

        foreach ($rows as $row) {
            $status = $row->status?->value;
            if (! is_string($status) || ! isset($months[1][$status])) {
                continue;
            }
            $month = (int) CarbonImmutable::parse((string) $row->getRawOriginal('attendance_date'))->month;
            $months[$month][$status] += (int) $row->aggregate;
        }

        return $months;
    }
}
