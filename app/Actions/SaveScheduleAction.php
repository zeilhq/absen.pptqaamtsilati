<?php

namespace App\Actions;

use App\Enums\DayOfWeek;
use App\Models\KbmSchedule;
use App\Models\TeachingGroup;
use App\Models\User;
use App\Services\Telegram\TelegramNotifier;
use DomainException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

final class SaveScheduleAction
{
    public function __construct(private TelegramNotifier $telegram) {}

    /**
     * Create a KBM schedule for an academic (teacher_id null = all teachers in that academic).
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(?KbmSchedule $schedule, array $data, User $actor): KbmSchedule
    {
        $validated = Validator::make($data, [
            'teacher_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', 'pengajar')],
            'teaching_group_id' => ['nullable', 'integer', 'exists:teaching_groups,id'],
            'academic_group_id' => ['required', 'integer', 'exists:academic_groups,id'],
            'day_of_week' => ['required', 'integer', 'between:1,7'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
        ])->validate();

        if (($validated['teaching_group_id'] ?? null) !== null && ! TeachingGroup::query()
            ->whereKey($validated['teaching_group_id'])
            ->where('academic_group_id', $validated['academic_group_id'])
            ->exists()) {
            throw new DomainException('Kelompok pengajar tidak sesuai dengan akademik yang dipilih.');
        }

        $validated['teacher_id'] = $validated['teacher_id'] ?? null;
        $validated['teaching_group_id'] = $validated['teaching_group_id'] ?? null;
        $validated['is_custom'] = $validated['teacher_id'] !== null;

        $payload = [
            'teacher_id' => $validated['teacher_id'],
            'teaching_group_id' => $validated['teaching_group_id'],
            'academic_group_id' => $validated['academic_group_id'],
            'day_of_week' => (int) $validated['day_of_week'],
            'start_time' => $validated['start_time'].':00',
            'end_time' => $validated['end_time'].':00',
            'is_custom' => $validated['is_custom'],
        ];

        if ($schedule && $schedule->exists) {
            $before = $schedule->only(['teacher_id', 'academic_group_id', 'day_of_week', 'start_time', 'end_time']);
            $schedule->update($payload);
            $action = 'diperbarui';
            $after = $schedule->fresh()->only(['teacher_id', 'academic_group_id', 'day_of_week', 'start_time', 'end_time']);
        } else {
            $before = null;
            $schedule = KbmSchedule::query()->create($payload);
            $action = 'ditambahkan';
            $after = $schedule->only(['teacher_id', 'academic_group_id', 'day_of_week', 'start_time', 'end_time']);
        }

        $schedule->loadMissing(['teacher', 'academicGroup']);
        $day = DayOfWeek::tryFrom($schedule->day_of_week)?->label() ?? '-';
        $academic = $schedule->academicGroup?->name ?? 'Tanpa akademik';
        $kind = $schedule->is_custom ? ' khusus '.($schedule->teacher?->name ?? 'pengajar') : '';
        $line = "Jadwal KBM {$academic}{$kind} {$action}: {$day}, ".$schedule->timeRange().' WIB';

        $this->telegram->scheduleChanged(
            $schedule->id.':'.($before === null ? 'create' : 'update:'.substr(sha1((string) json_encode($after)), 0, 10)),
            $line,
            $actor,
        );

        return $schedule;
    }
}
