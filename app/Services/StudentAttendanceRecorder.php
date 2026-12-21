<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Models\KbmSchedule;
use App\Models\StudentAttendance;
use App\Models\TeachingGroup;
use App\Models\User;
use App\Services\Telegram\TelegramNotifier;
use App\Services\WhatsApp\WhatsAppNotifier;
use Illuminate\Support\Collection;

final class StudentAttendanceRecorder
{
    public function __construct(
        private WhatsAppNotifier $wa,
        private TelegramNotifier $telegram,
    ) {}

    /**
     * Upsert attendance rows for one group/schedule/date and notify Alfa events.
     *
     * @param  array<int, array{student_id: int|string, status: string, notes?: string|null, setoran?: string|null}>  $records
     * @return Collection<int, StudentAttendance>
     */
    public function record(TeachingGroup $group, KbmSchedule $schedule, string $date, array $records, User $recorder): Collection
    {
        $saved = collect();

        foreach ($records as $record) {
            $attendance = StudentAttendance::query()
                ->where('student_id', (int) $record['student_id'])
                ->where('kbm_schedule_id', $schedule->id)
                ->whereDate('attendance_date', $date)
                ->first();

            $statusValue = isset($record['status']) ? trim((string) $record['status']) : '';
            if ($statusValue === '') {
                if ($attendance) {
                    $attendance->delete();
                }

                continue;
            }

            $values = [
                'teaching_group_id' => $group->id,
                'recorded_by' => $recorder->id,
                'status' => $statusValue,
                'notes' => trim((string) ($record['notes'] ?? '')),
                'setoran' => isset($record['setoran']) && trim((string) $record['setoran']) !== '' ? trim((string) $record['setoran']) : null,
            ];

            if ($attendance) {
                $attendance->update($values);
            } else {
                $attendance = StudentAttendance::query()->create([
                    ...$values,
                    'student_id' => (int) $record['student_id'],
                    'kbm_schedule_id' => $schedule->id,
                    'attendance_date' => $date,
                ]);
            }

            $saved->push($attendance);
        }

        foreach ($saved as $attendance) {
            if ($attendance->status === AttendanceStatus::Alfa) {
                $this->wa->studentAlfa($attendance);
                $this->telegram->studentAlfa($attendance);
            }
        }

        return $saved;
    }
}
