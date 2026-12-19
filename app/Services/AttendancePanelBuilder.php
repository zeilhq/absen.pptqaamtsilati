<?php

namespace App\Services;

use App\Actions\RecordStudentAttendanceAction;
use App\Enums\AttendanceStatus;
use App\Enums\DayOfWeek;
use App\Enums\StudentStatus;
use App\Enums\UserRole;
use App\Models\AcademicGroup;
use App\Models\KbmSchedule;
use App\Models\StudentAttendance;
use App\Models\TeacherAttendance;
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

        $groups = $this->studentRecorder
            ->accessibleGroups($user, $academicId)
            ->with(['teacher:id,name', 'academicGroup:id,name'])
            ->orderBy('name')
            ->get();

        $selectedGroupId = (int) $request->query('teaching_group_id');
        $group = $groups->firstWhere('id', $selectedGroupId) ?? $groups->first();

        $dateString = $this->resolveDate($request->query('date'));
        $date = CarbonImmutable::parse($dateString);

        $schedules = collect();
        if ($group && $group->teacher) {
            $schedules = $this->effective->forTeacherOnDate($group->teacher, $date, $group->academic_group_id);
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

        $props = [
            'groups' => $groups->map(fn (TeachingGroup $g): array => [
                'id' => $g->id,
                'name' => $g->name,
                'teacher' => $g->teacher?->name,
                'academic_group' => $g->academicGroup?->name,
            ])->all(),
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

        if ($user->isAdmin()) {
            $props['academics'] = AcademicGroup::query()->orderBy('sort_order')->orderBy('name')->get(['id', 'name'])->all();
            $props['selectedAcademicId'] = $academicId;
        }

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

        $allRows = $this->effective->forDate($date);
        $teacherModels = new EloquentCollection(array_map(fn (array $row): User => $row['teacher'], $allRows));
        $teacherModels->loadMissing('academicGroups:id');

        $filteredRows = collect($allRows)->filter(function (array $row) use ($academicId): bool {
            if (! $academicId) {
                return true;
            }

            /** @var User $teacher */
            $teacher = $row['teacher'];
            $inAcademic = $teacher->academicGroups->contains('id', $academicId);
            $hasAcademicSchedule = $row['schedules']->contains(fn (KbmSchedule $s): bool => $s->academic_group_id === $academicId);

            return $inAcademic || $hasAcademicSchedule;
        })->map(function (array $row) use ($academicId): array {
            $schedules = $academicId
                ? $row['schedules']->filter(fn (KbmSchedule $s): bool => $s->academic_group_id === $academicId)->values()
                : $row['schedules'];

            return [
                'teacher' => $row['teacher'],
                'schedules' => $schedules,
            ];
        })->values();

        $allowedTeacherIds = $filteredRows->map(fn (array $row): int => $row['teacher']->id)->all();

        $records = TeacherAttendance::query()
            ->with(['teacher:id,name', 'schedule:id,start_time,end_time,academic_group_id', 'inputter:id,name'])
            ->whereDate('attendance_date', $dateString)
            ->when($academicId !== null, function ($query) use ($allowedTeacherIds, $academicId): void {
                $query->where(function ($sub) use ($allowedTeacherIds, $academicId): void {
                    $sub->whereIn('teacher_id', $allowedTeacherIds ?: [0])
                        ->orWhereHas('schedule', fn ($q) => $q->where('academic_group_id', $academicId));
                });
            })
            ->orderByDesc('id')
            ->get();

        $recorded = $records->keyBy(fn (TeacherAttendance $a): string => $a->teacher_id.'|'.($a->kbm_schedule_id ?? 'none'));

        $rows = $filteredRows->map(fn (array $row): array => [
            'teacher' => ['id' => $row['teacher']->id, 'name' => $row['teacher']->name],
            'schedules' => $row['schedules']->map(fn (KbmSchedule $schedule): array => [
                'id' => $schedule->id,
                'day_of_week' => $schedule->day_of_week,
                'time' => $schedule->timeRange(),
                'academic' => $schedule->academicGroup?->name,
                'record' => ($record = $recorded->get($row['teacher']->id.'|'.$schedule->id)) ? [
                    'id' => $record->id,
                    'status' => $record->status->value,
                    'status_label' => $record->status->label(),
                    'reason' => $record->reason,
                    'approval_status' => $record->approval_status->value,
                    'approval_label' => $record->approval_status->label(),
                ] : null,
            ])->values()->all(),
        ])->values()->all();

        $schedulesForForm = $filteredRows
            ->mapWithKeys(fn (array $row): array => [
                $row['teacher']->id => $row['schedules']->map(fn (KbmSchedule $s): array => [
                    'id' => $s->id,
                    'label' => $s->timeRange().' WIB'.($s->academicGroup ? ' · '.$s->academicGroup->name : ''),
                ])->values()->all(),
            ])->all();

        $teachersQuery = User::query()
            ->where('role', UserRole::Pengajar)
            ->where('is_active', true)
            ->orderBy('name');

        if ($academicId !== null) {
            $teachersQuery->whereIn('id', $allowedTeacherIds ?: [0]);
        }

        $props = [
            'date' => $dateString,
            'dateLabel' => $date->locale('id')->translatedFormat('l, j F Y'),
            'rows' => $rows,
            'schedulesForForm' => $schedulesForForm,
            'teachers' => $teachersQuery->get(['id', 'name'])->all(),
            'records' => $records->map(fn (TeacherAttendance $a): array => [
                'id' => $a->id,
                'teacher' => $a->teacher?->name,
                'time' => $a->schedule?->timeRange(),
                'status' => $a->status->value,
                'status_label' => $a->status->label(),
                'reason' => $a->reason,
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

        if ($user->isAdmin()) {
            $props['academics'] = AcademicGroup::query()->orderBy('sort_order')->orderBy('name')->get(['id', 'name'])->all();
            $props['selectedAcademicId'] = $academicId;
        }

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
