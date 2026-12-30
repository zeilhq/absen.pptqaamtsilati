<?php

namespace App\Services;

use App\Actions\RecordStudentAttendanceAction;
use App\Enums\ApprovalStatus;
use App\Enums\AttendanceSource;
use App\Enums\AttendanceStatus;
use App\Enums\DayOfWeek;
use App\Enums\StudentStatus;
use App\Enums\UserRole;
use App\Models\AcademicGroup;
use App\Models\KbmHoliday;
use App\Models\KbmSchedule;
use App\Models\StudentAttendance;
use App\Models\TeacherAttendance;
use App\Models\TeacherSubstitution;
use App\Models\TeachingGroup;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\Request;

final class AttendancePanelBuilder
{
    public function __construct(
        private EffectiveSchedule $effective,
        private RecordStudentAttendanceAction $studentRecorder,
    ) {}

    /**
     * Build Inertia props for shared/StudentAttendance.
     *
     * @return array<string, mixed>
     */
    public function studentPanel(Request $request, User $user, ?int $academicId = null): array
    {
        $academicId = $academicId ?: null;

        $dateString = $this->resolveDate($request->query('date'));
        $date = CarbonImmutable::parse($dateString);

        $groups = $this->studentRecorder
            ->accessibleGroups($user, $academicId, $dateString)
            ->with(['teacher:id,name', 'academicGroup:id,name'])
            ->orderBy('name')
            ->get()
            ->sortByDesc(fn (TeachingGroup $g): int => (int) $g->teacher_id === $user->id ? 1 : 0)
            ->values();

        $selectedGroupId = (int) $request->query('teaching_group_id');
        $group = $groups->firstWhere('id', $selectedGroupId) ?? $groups->first();

        $schedules = collect();
        if ($group && $group->teacher) {
            $schedules = $this->effective->forTeacherOnDate($group->teacher, $date, $group->academic_group_id);
        } elseif ($group && $group->academic_group_id) {
            $schedules = KbmSchedule::query()
                ->with('academicGroup')
                ->where('academic_group_id', $group->academic_group_id)
                ->where('day_of_week', $date->dayOfWeekIso)
                ->whereNull('teacher_id')
                ->orderBy('start_time')
                ->get();
        }

        $selectedScheduleId = (int) $request->query('kbm_schedule_id');
        $schedule = $schedules->firstWhere('id', $selectedScheduleId) ?? $schedules->first();

        $students = $group
            ? $group->students()->where('status', StudentStatus::Active->value)->orderBy('name')->get(['students.id', 'students.nis', 'students.name'])
            : collect();

        $attendances = $group && $schedule
            ? StudentAttendance::query()
                ->where('teaching_group_id', $group->id)
                ->where('kbm_schedule_id', $schedule->id)
                ->whereDate('attendance_date', $dateString)
                ->get()
                ->keyBy('student_id')
            : collect();

        $holiday = null;
        if ($schedule) {
            $holiday = KbmHoliday::query()
                ->whereDate('holiday_date', $dateString)
                ->where(function ($query) use ($schedule): void {
                    $query->where('kbm_schedule_id', $schedule->id)
                        ->orWhereHas('schedule', function ($scheduleQuery) use ($schedule): void {
                            $scheduleQuery
                                ->where('academic_group_id', $schedule->academic_group_id)
                                ->where('start_time', $schedule->start_time)
                                ->where('end_time', $schedule->end_time);
                        });
                })
                ->first();
        }

        $substitution = null;
        if (
            $group
            && in_array($user->role, [UserRole::Pengajar, UserRole::Supervisor], true)
            && (int) $group->teacher_id !== $user->id
        ) {
            $subRecord = $group->substitutions()
                ->with(['originalTeacher:id,name', 'schedule:id,start_time,end_time'])
                ->whereDate('substitution_date', $dateString)
                ->where('substitute_teacher_id', $user->id)
                ->where(function ($query) use ($schedule): void {
                    $query->whereNull('kbm_schedule_id');
                    if ($schedule) {
                        $query->orWhere('kbm_schedule_id', $schedule->id);
                    }
                })
                ->first();

            if ($subRecord) {
                $substitution = [
                    'original_teacher' => $subRecord->originalTeacher?->name ?? $group->teacher?->name ?? '-',
                    'reason' => $subRecord->reason,
                    'time' => $subRecord->schedule?->timeRange(),
                ];
            }
        }

        $subsForDate = in_array($user->role, [UserRole::Pengajar, UserRole::Supervisor], true)
            ? TeacherSubstitution::query()
                ->whereDate('substitution_date', $dateString)
                ->where('substitute_teacher_id', $user->id)
                ->get()
                ->keyBy('teaching_group_id')
            : collect();

        $props = [
            'groups' => $groups->map(function (TeachingGroup $g) use ($user, $subsForDate): array {
                $sub = $subsForDate->get($g->id);
                $isSubstitute = in_array($user->role, [UserRole::Pengajar, UserRole::Supervisor], true)
                    && (int) $g->teacher_id !== $user->id
                    && $sub !== null;

                return [
                    'id' => $g->id,
                    'name' => $g->name,
                    'teacher' => $g->teacher?->name,
                    'academic_group' => $g->academicGroup?->name,
                    'is_substitute' => $isSubstitute,
                    'substitute_reason' => $sub?->reason,
                ];
            })->all(),
            'selectedGroupId' => $group?->id,
            'selectedGroup' => $group ? [
                'id' => $group->id,
                'name' => $group->name,
                'teacher' => $group->teacher?->name,
                'academic_group' => $group->academicGroup?->name,
            ] : null,
            'date' => $dateString,
            'dateLabel' => $date->locale('id')->translatedFormat('l, j F Y'),
            'scheduleOptions' => $schedules->map(fn (KbmSchedule $s): array => [
                'id' => $s->id,
                'label' => $s->timeRange().' WIB'.($s->academicGroup ? ' · '.$s->academicGroup->name : ''),
            ])->values()->all(),
            'selectedScheduleId' => $schedule?->id,
            'holiday' => $holiday ? [
                'reason' => $holiday->reason,
                'label' => 'KBM libur karena '.$holiday->reason,
            ] : null,
            'substitution' => $substitution,
            'students' => $students->map(fn ($student): array => [
                'id' => $student->id,
                'nis' => $student->nis,
                'name' => $student->name,
                'attendance' => ($a = $attendances->get($student->id)) ? [
                    'id' => $a->id,
                    'status' => $a->status->value,
                    'notes' => $a->notes,
                    'setoran' => $a->setoran,
                ] : null,
            ])->values()->all(),
            'statusOptions' => collect(AttendanceStatus::cases())->map(fn (AttendanceStatus $s): array => [
                'value' => $s->value,
                'label' => $s->label(),
            ])->all(),
            'role' => $user->role->value,
        ];

        $props['academics'] = AcademicGroup::query()->orderBy('sort_order')->orderBy('name')->get(['id', 'name'])->all();
        $props['selectedAcademicId'] = $academicId;

        return $props;
    }

    /**
     * Build Inertia props for supervisor/TeacherAttendance.
     *
     * @return array<string, mixed>
     */
    public function teacherPanel(Request $request, User $user, ?int $academicId = null): array
    {
        $academicId = $academicId ?: null;
        $dateString = $this->resolveDate($request->query('date'));
        $date = CarbonImmutable::parse($dateString);

        $allRows = $this->effective->forDate($date, $academicId);
        $teacherModels = new EloquentCollection(array_map(fn (array $row): User => $row['teacher'], $allRows));
        $teacherModels->loadMissing('academicGroups:id');

        $memberIds = $academicId
            ? TeachingGroup::query()
                ->where('academic_group_id', $academicId)
                ->with(['teacher:id', 'teachers:id'])
                ->get()
                ->flatMap(fn (TeachingGroup $group): array => [
                    ...($group->teacher ? [(int) $group->teacher->id] : []),
                    ...$group->teachers->map(fn (User $teacher): int => (int) $teacher->id)->all(),
                ])
                ->unique()
                ->values()
                ->all()
            : [];

        $filteredRows = collect($allRows)
            ->filter(fn (array $row): bool => ! $academicId || in_array((int) $row['teacher']->id, $memberIds, true))
            ->map(function (array $row) use ($academicId): array {
                if ($academicId) {
                    $schedules = $row['schedules']
                        ->filter(fn (KbmSchedule $s): bool => $s->academic_group_id === $academicId)
                        ->unique(fn (KbmSchedule $s): string => substr($s->start_time, 0, 5).'-'.substr($s->end_time, 0, 5))
                        ->sortBy('start_time')
                        ->values();
                } else {
                    $schedules = $row['schedules'];
                }

                return [
                    'teacher' => $row['teacher'],
                    'schedules' => $schedules,
                ];
            })
            ->filter(fn (array $row): bool => $row['schedules']->isNotEmpty())
            ->values();

        $allowedTeacherIds = $filteredRows->map(fn (array $row): int => $row['teacher']->id)->all();

        $records = TeacherAttendance::query()
            ->with(['teacher:id,name', 'schedule:id,start_time,end_time,academic_group_id', 'inputter:id,name'])
            ->whereDate('attendance_date', $dateString)
            ->where(function ($query): void {
                $query->where('source', '!=', AttendanceSource::AcademicRequest)
                    ->orWhere('approval_status', ApprovalStatus::Approved);
            })
            ->when($academicId !== null, function ($query) use ($allowedTeacherIds, $academicId): void {
                $query->where(function ($sub) use ($allowedTeacherIds, $academicId): void {
                    $sub->whereIn('teacher_id', $allowedTeacherIds ?: [0])
                        ->orWhereHas('schedule', fn ($q) => $q->where('academic_group_id', $academicId));
                });
            })
            ->orderByDesc('id')
            ->get();

        $recorded = $records->keyBy(fn (TeacherAttendance $a): string => $a->teacher_id.'|'.($a->kbm_schedule_id ?? 'none'));
        $approvedLeaveRecords = $records
            ->filter(fn (TeacherAttendance $a): bool => $a->source === AttendanceSource::AcademicRequest
                && $a->approval_status === ApprovalStatus::Approved);

        foreach ($filteredRows as $rowIndex => $row) {
            $teacherId = (int) $row['teacher']->id;
            foreach ($row['schedules'] as $scheduleIndex => $schedule) {
                $leave = $approvedLeaveRecords->first(
                    fn (TeacherAttendance $a): bool => $a->teacher_id === $teacherId
                        && (
                            $a->kbm_schedule_id === null
                            || (int) $a->kbm_schedule_id === (int) $schedule->id
                        )
                        && $a->attendance_date?->toDateString() === $dateString,
                );

                if ($leave) {
                    $recorded->put($teacherId.'|'.$schedule->id, $leave);
                }
            }
        }
        $dateHolidays = KbmHoliday::query()
            ->with('schedule:id,academic_group_id,start_time,end_time')
            ->whereDate('holiday_date', $dateString)
            ->get();

        $holidaysById = $dateHolidays->keyBy('kbm_schedule_id');
        $holidaysBySlot = $dateHolidays
            ->filter(fn (KbmHoliday $h): bool => $h->schedule !== null)
            ->keyBy(fn (KbmHoliday $h): string => ($h->schedule->academic_group_id ?? $h->academic_group_id ?? '0')
                .'|'.substr($h->schedule->start_time, 0, 5)
                .'-'.substr($h->schedule->end_time, 0, 5));

        $rows = $filteredRows->map(fn (array $row): array => [
            'teacher' => ['id' => $row['teacher']->id, 'name' => $row['teacher']->name],
            'schedules' => $row['schedules']->map(function (KbmSchedule $schedule) use ($recorded, $holidaysById, $holidaysBySlot, $row): array {
                $record = $recorded->get($row['teacher']->id.'|'.$schedule->id);
                $slotKey = ($schedule->academic_group_id ?? '0')
                    .'|'.substr($schedule->start_time, 0, 5)
                    .'-'.substr($schedule->end_time, 0, 5);
                $holiday = $holidaysById->get($schedule->id) ?? $holidaysBySlot->get($slotKey);

                return [
                    'id' => $schedule->id,
                    'day_of_week' => $schedule->day_of_week,
                    'time' => $schedule->timeRange(),
                    'academic' => $schedule->academicGroup?->name,
                    'holiday' => $holiday ? [
                        'reason' => $holiday->reason,
                        'label' => 'KBM libur karena '.$holiday->reason,
                    ] : null,
                    'record' => $record ? [
                        'id' => $record->id,
                        'status' => $record->status->value,
                        'status_label' => $record->status->label(),
                        'reason' => $record->reason,
                        'class_notes' => $record->class_notes,
                        'approval_status' => $record->approval_status->value,
                        'approval_label' => $record->approval_status->label(),
                    ] : null,
                ];
            })->values()->all(),
        ])->values()->all();

        $schedulesForForm = $filteredRows
            ->mapWithKeys(fn (array $row): array => [
                $row['teacher']->id => $row['schedules']->map(fn (KbmSchedule $s): array => [
                    'id' => $s->id,
                    'label' => $s->timeRange().' WIB'.($s->academicGroup ? ' · '.$s->academicGroup->name : ''),
                ])->values()->all(),
            ])->all();

        $teachersQuery = User::query()
            ->where('is_active', true)
            ->orderBy('name');

        if ($academicId !== null) {
            $teachersQuery->whereIn('id', $allowedTeacherIds ?: [0]);
        } else {
            $teachersQuery->where(function ($query): void {
                $query->where('role', UserRole::Pengajar)
                    ->orWhereHas('teachingGroups')
                    ->orWhereHas('teachingGroupsViaPivot');
            });
        }

        $props = [
            'date' => $dateString,
            'dateLabel' => $date->locale('id')->translatedFormat('l, j F Y'),
            'rows' => $rows,
            'schedulesForForm' => $schedulesForForm,
            'teachers' => $teachersQuery->get(['id', 'name'])->all(),
            'records' => $records->map(fn (TeacherAttendance $a): array => [
                'id' => $a->id,
                'teacher_id' => $a->teacher_id,
                'teacher' => $a->teacher?->name,
                'kbm_schedule_id' => $a->kbm_schedule_id,
                'time' => $a->schedule?->timeRange(),
                'status' => $a->status->value,
                'status_label' => $a->status->label(),
                'reason' => $a->reason,
                'class_notes' => $a->class_notes,
                'source' => $a->source->value,
                'source_label' => $a->source->label(),
                'approval_status' => $a->approval_status->value,
                'approval_label' => $a->approval_status->label(),
                'inputter' => $a->inputter?->name,
            ])->all(),
            'statusOptions' => collect([AttendanceStatus::Hadir, AttendanceStatus::Izin, AttendanceStatus::Alfa])->map(fn (AttendanceStatus $s): array => [
                'value' => $s->value,
                'label' => $s->label(),
            ])->all(),
            'days' => DayOfWeek::options(),
            'role' => $user->role->value,
        ];

        $props['academics'] = AcademicGroup::query()->orderBy('sort_order')->orderBy('name')->get(['id', 'name'])->all();
        if (in_array($user->role, [UserRole::Supervisor, UserRole::Akademik], true)) {
            $allowedIds = array_values(array_unique(array_map('intval', [
                ...$user->academicGroupIds(),
                ...$user->ledAcademicGroups()->pluck('id')->all(),
                ...TeachingGroup::query()->where('teacher_id', $user->id)->whereNotNull('academic_group_id')->pluck('academic_group_id')->all(),
                ...TeachingGroup::query()->whereHas('teachers', fn ($q) => $q->where('users.id', $user->id))->whereNotNull('academic_group_id')->pluck('academic_group_id')->all(),
            ])));
            $props['academics'] = AcademicGroup::query()
                ->whereIn('id', $allowedIds ?: [0])
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(['id', 'name'])
                ->all();
        }
        $props['selectedAcademicId'] = $academicId;

        return $props;
    }

    private function resolveDate(mixed $value): string
    {
        if (is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1) {
            return CarbonImmutable::parse($value)->toDateString();
        }

        return now()->toDateString();
    }
}
