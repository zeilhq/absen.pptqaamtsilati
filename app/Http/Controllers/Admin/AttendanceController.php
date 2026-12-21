<?php

namespace App\Http\Controllers\Admin;

use App\Actions\RecordStudentAttendanceAction;
use App\Actions\RecordTeacherAttendanceAction;
use App\Http\Controllers\Controller;
use App\Models\AcademicGroup;
use App\Models\KbmHoliday;
use App\Models\KbmSchedule;
use App\Models\TeachingGroup;
use App\Services\AttendancePanelBuilder;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AttendanceController extends Controller
{
    public function index(Request $request): Response
    {
        $academics = AcademicGroup::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name']);

        $isHolidayTab = $request->query('tab') === 'libur';

        if ($isHolidayTab) {
            $rawMonth = (string) $request->query('month', '');
            $month = preg_match('/^\d{4}-\d{2}$/', $rawMonth) === 1
                ? $rawMonth
                : CarbonImmutable::now()->format('Y-m');

            $monthStart = CarbonImmutable::parse($month.'-01')->startOfMonth()->toDateString();
            $monthEnd = CarbonImmutable::parse($month.'-01')->endOfMonth()->toDateString();

            $allSchedules = KbmSchedule::query()
                ->whereNotNull('academic_group_id')
                ->orderBy('start_time')
                ->orderBy('day_of_week')
                ->get();

            $sessionsByAcademic = $academics->map(function (AcademicGroup $academic) use ($allSchedules): array {
                $rows = $allSchedules->where('academic_group_id', $academic->id);
                $grouped = $rows->groupBy(
                    fn (KbmSchedule $s): string => substr($s->start_time, 0, 5).'-'.substr($s->end_time, 0, 5),
                )->sortKeys();

                $sessions = $grouped->values()->map(function ($slotRows, int $idx): array {
                    /** @var KbmSchedule $first */
                    $first = $slotRows->first();

                    return [
                        'schedule_ids' => $slotRows->pluck('id')->values()->all(),
                        'primary_id' => $first->id,
                        'days_of_week' => $slotRows->pluck('day_of_week')->map(fn ($d): int => (int) $d)->unique()->values()->all(),
                        'day_schedule_ids' => $slotRows->mapWithKeys(
                            fn (KbmSchedule $s): array => [(int) $s->day_of_week => $s->id],
                        )->all(),
                        'label' => 'KBM '.($idx + 1),
                        'time' => $first->timeRange(),
                    ];
                })->all();

                return [
                    'id' => $academic->id,
                    'name' => $academic->name,
                    'sessions' => $sessions,
                ];
            })->all();

            $holidaysByDate = KbmHoliday::query()
                ->with(['academicGroup:id,name', 'schedule'])
                ->whereBetween('holiday_date', [$monthStart, $monthEnd])
                ->orderBy('holiday_date')
                ->orderBy('id')
                ->get()
                ->groupBy(fn (KbmHoliday $h): string => (string) $h->holiday_date?->toDateString())
                ->map(fn ($rows): array => $rows->map(fn (KbmHoliday $h): array => [
                    'id' => $h->id,
                    'academic_group_id' => $h->academic_group_id,
                    'academic_name' => $h->academicGroup?->name,
                    'kbm_schedule_id' => $h->kbm_schedule_id,
                    'time' => $h->schedule?->timeRange(),
                    'reason' => $h->reason,
                ])->values()->all())
                ->all();

            return Inertia::render('admin/Attendance', [
                'tab' => 'libur',
                'month' => $month,
                'holidayAcademics' => $sessionsByAcademic,
                'holidaysByDate' => $holidaysByDate,
                'academics' => $academics->all(),
                'selectedAcademicId' => null,
                'teachingGroups' => [],
            ]);
        }

        $academicFilter = $request->integer('academic_group_id') ?: ($academics->first()?->id ?: null);

        $teachingGroups = TeachingGroup::query()
            ->with(['teacher:id,name', 'academicGroup:id,name'])
            ->withCount('students')
            ->when($academicFilter, fn ($q) => $q->where('academic_group_id', $academicFilter))
            ->orderBy('name')
            ->get()
            ->map(fn (TeachingGroup $group): array => [
                'id' => $group->id,
                'name' => $group->name,
                'teacher_id' => $group->teacher_id,
                'teacher_name' => $group->teacher?->name ?? 'Belum ada pengajar',
                'academic_group_id' => $group->academic_group_id,
                'academic_group_name' => $group->academicGroup?->name,
                'students_count' => $group->students_count,
            ])
            ->values()
            ->all();

        $today = CarbonImmutable::now();
        $todayDate = $today->toDateString();
        $dayOfWeek = $today->dayOfWeekIso;

        $academicSchedules = KbmSchedule::query()
            ->when($academicFilter, fn ($q) => $q->where('academic_group_id', $academicFilter))
            ->orderBy('start_time')
            ->orderBy('day_of_week')
            ->get();

        if ($academicSchedules->isEmpty()) {
            $academicSchedules = KbmSchedule::query()
                ->whereNull('academic_group_id')
                ->orderBy('start_time')
                ->orderBy('day_of_week')
                ->get();
        }

        // Group strictly by unique (start_time, end_time) to match Jam KBM sessions (KBM 1, KBM 2, ...)
        $sessionGroups = $academicSchedules->groupBy(
            fn (KbmSchedule $s): string => substr($s->start_time, 0, 5).'-'.substr($s->end_time, 0, 5),
        )->sortKeys();

        $selectedRows = $sessionGroups
            ->map(fn ($rows) => $rows->firstWhere('day_of_week', $dayOfWeek))
            ->filter()
            ->values();

        $dateHolidays = KbmHoliday::query()
            ->with('schedule:id,academic_group_id,start_time,end_time')
            ->whereDate('holiday_date', $todayDate)
            ->get();

        $holidayMap = $dateHolidays->keyBy('kbm_schedule_id');
        $holidaySlotMap = $dateHolidays
            ->filter(fn (KbmHoliday $h): bool => $h->schedule !== null)
            ->keyBy(fn (KbmHoliday $h): string => ($h->schedule->academic_group_id ?? $h->academic_group_id ?? '0')
                .'|'.substr($h->schedule->start_time, 0, 5)
                .'-'.substr($h->schedule->end_time, 0, 5));

        $todaySchedules = $selectedRows
            ->map(function (KbmSchedule $schedule, int $index) use ($holidayMap, $holidaySlotMap): array {
                $slotKey = ($schedule->academic_group_id ?? '0')
                    .'|'.substr($schedule->start_time, 0, 5)
                    .'-'.substr($schedule->end_time, 0, 5);
                $holiday = $holidayMap->get($schedule->id) ?? $holidaySlotMap->get($slotKey);

                return [
                    'id' => $schedule->id,
                    'label' => 'KBM '.($index + 1),
                    'time' => $schedule->timeRange(),
                    'is_holiday' => $holiday !== null,
                    'holiday_reason' => $holiday?->reason,
                ];
            })
            ->all();

        return Inertia::render('admin/Attendance', [
            'academics' => $academics->all(),
            'selectedAcademicId' => $academicFilter,
            'teachingGroups' => $teachingGroups,
            'todayDate' => $todayDate,
            'todaySchedules' => $todaySchedules,
        ]);
    }

    public function storeHoliday(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'academic_group_id' => ['nullable', 'integer', 'exists:academic_groups,id'],
            'holiday_date' => ['required', 'date'],
            'kbm_schedule_ids' => ['present', 'array'],
            'kbm_schedule_ids.*' => ['integer', 'exists:kbm_schedules,id'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $academicId = $data['academic_group_id'] ?? null;
        $selectedIds = array_values(array_unique(array_map('intval', $data['kbm_schedule_ids'])));
        $reason = trim((string) ($data['reason'] ?? ''));

        if ($selectedIds !== [] && $reason === '') {
            return back()->withErrors(['reason' => 'Isi keterangan alasan libur.']);
        }

        $deleteQuery = KbmHoliday::query()
            ->whereDate('holiday_date', $data['holiday_date'])
            ->when(
                $academicId !== null,
                fn ($q) => $q->where('academic_group_id', $academicId),
                fn ($q) => $q->whereNull('academic_group_id'),
            );

        if ($selectedIds !== []) {
            $deleteQuery->whereNotIn('kbm_schedule_id', $selectedIds);
        }
        $deleteQuery->delete();

        foreach ($selectedIds as $scheduleId) {
            $existing = KbmHoliday::query()
                ->whereDate('holiday_date', $data['holiday_date'])
                ->where('kbm_schedule_id', $scheduleId)
                ->first();

            if ($existing) {
                $existing->update([
                    'academic_group_id' => $academicId,
                    'reason' => $reason,
                    'created_by' => $request->user()?->id,
                ]);
            } else {
                KbmHoliday::query()->create([
                    'holiday_date' => $data['holiday_date'],
                    'kbm_schedule_id' => $scheduleId,
                    'academic_group_id' => $academicId,
                    'reason' => $reason,
                    'created_by' => $request->user()?->id,
                ]);
            }
        }

        return back()->with(
            'success',
            $selectedIds === [] ? 'Libur KBM berhasil dibatalkan.' : 'Status libur KBM berhasil disimpan.',
        );
    }

    public function santri(Request $request, AttendancePanelBuilder $panel): Response
    {
        return Inertia::render(
            'shared/StudentAttendance',
            $panel->studentPanel($request, $request->user(), $request->integer('academic_group_id') ?: null),
        );
    }

    public function storeSantri(Request $request, RecordStudentAttendanceAction $action): RedirectResponse
    {
        $action->handle($request->all(), $request->user());

        return back()->with('success', 'Absensi santri berhasil disimpan.');
    }

    public function pengajar(Request $request, AttendancePanelBuilder $panel): Response
    {
        $academicId = $request->integer('academic_group_id')
            ?: AcademicGroup::query()->orderBy('sort_order')->orderBy('name')->value('id');

        return Inertia::render(
            'supervisor/TeacherAttendance',
            $panel->teacherPanel($request, $request->user(), $academicId ? (int) $academicId : null),
        );
    }

    public function storePengajar(Request $request, RecordTeacherAttendanceAction $action): RedirectResponse
    {
        $action->handle($request->all(), $request->user());

        return back()->with('success', 'Absensi pengajar berhasil disimpan.');
    }
}
