<?php

namespace App\Actions;

use App\Enums\ApprovalStatus;
use App\Enums\AttendanceSource;
use App\Models\TeacherAttendance;
use App\Models\User;
use App\Services\Telegram\TelegramNotifier;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

final class RecordTeacherAttendanceAction
{
    public function __construct(private TelegramNotifier $telegram) {}

    /**
     * Validate and store an immediately approved teacher attendance record.
     *
     * @param  array<string, mixed>  $input
     */
    public function handle(array $input, User $actor): ?TeacherAttendance
    {
        $unrecord = filter_var($input['unrecord'] ?? false, FILTER_VALIDATE_BOOLEAN);

        $data = Validator::make($input, [
            'teacher_id' => ['required', 'integer', Rule::exists('users', 'id')],
            'kbm_schedule_id' => ['nullable', 'integer', 'exists:kbm_schedules,id'],
            'attendance_date' => ['required', 'date'],
            'status' => [$unrecord ? 'nullable' : 'required', Rule::in(['hadir', 'alfa', 'izin'])],
            'reason' => ['nullable', 'string', 'max:500'],
            'class_notes' => ['nullable', 'string', 'max:500'],
        ])->validate();

        $date = CarbonImmutable::parse($data['attendance_date'])->toDateString();
        $scheduleId = $data['kbm_schedule_id'] ?? null;

        if ($unrecord) {
            TeacherAttendance::query()
                ->where('teacher_id', $data['teacher_id'])
                ->whereDate('attendance_date', $date)
                ->when(
                    $scheduleId,
                    fn ($query) => $query->where('kbm_schedule_id', $scheduleId),
                    fn ($query) => $query->whereNull('kbm_schedule_id'),
                )
                ->delete();

            return null;
        }

        $attendance = TeacherAttendance::query()
            ->where('teacher_id', $data['teacher_id'])
            ->whereDate('attendance_date', $date)
            ->when(
                $scheduleId,
                fn ($query) => $query->where('kbm_schedule_id', $scheduleId),
                fn ($query) => $query->whereNull('kbm_schedule_id'),
            )
            ->first();

        $reason = array_key_exists('reason', $input)
            ? (filled($data['reason'] ?? null) ? trim((string) $data['reason']) : null)
            : $attendance?->reason;

        $classNotes = array_key_exists('class_notes', $input)
            ? (filled($data['class_notes'] ?? null) ? trim((string) $data['class_notes']) : null)
            : $attendance?->class_notes;

        $values = [
            'status' => $data['status'],
            'reason' => $reason,
            'class_notes' => $classNotes,
            'source' => AttendanceSource::SupervisorInput,
            'approval_status' => ApprovalStatus::Approved,
            'input_by' => $actor->id,
            'approved_by' => $actor->id,
            'approval_notes' => null,
        ];

        if ($attendance && $attendance->source === AttendanceSource::SupervisorInput) {
            $attendance->update($values);
            $attendance->refresh();
            if ($attendance->status->value === 'alfa') {
                $this->telegram->teacherAlfa($attendance);
            }

            return $attendance;
        }

        $record = TeacherAttendance::query()->updateOrCreate(
            [
                'teacher_id' => $data['teacher_id'],
                'kbm_schedule_id' => $scheduleId,
                'attendance_date' => $date,
            ],
            $values,
        );

        if ($record->status->value === 'alfa') {
            $this->telegram->teacherAlfa($record);
        }

        return $record;
    }
}
