<?php

namespace App\Http\Controllers\Supervisor;

use App\Http\Controllers\Controller;
use App\Models\AcademicGroup;
use App\Models\KbmHoliday;
use App\Models\KbmSchedule;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class HolidayController extends Controller
{
    public function index(Request $request): Response
    {
        $rawMonth = (string) $request->query('month', '');
        $month = preg_match('/^\d{4}-\d{2}$/', $rawMonth) === 1
            ? $rawMonth
            : CarbonImmutable::now()->format('Y-m');

        $monthStart = CarbonImmutable::parse($month.'-01')->startOfMonth()->toDateString();
        $monthEnd = CarbonImmutable::parse($month.'-01')->endOfMonth()->toDateString();

        $academics = AcademicGroup::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name']);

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

        $holidays = KbmHoliday::query()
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

        return Inertia::render('supervisor/Holidays', [
            'month' => $month,
            'academics' => $sessionsByAcademic,
            'holidaysByDate' => $holidays,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'holiday_date' => ['required', 'date'],
            'academic_group_id' => ['required', 'integer', 'exists:academic_groups,id'],
            'kbm_schedule_ids' => ['present', 'array'],
            'kbm_schedule_ids.*' => ['integer', 'exists:kbm_schedules,id'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $academicId = (int) $data['academic_group_id'];
        $selectedIds = array_values(array_unique(array_map('intval', $data['kbm_schedule_ids'])));
        $reason = trim((string) ($data['reason'] ?? ''));

        if ($selectedIds !== [] && $reason === '') {
            return back()->withErrors(['reason' => 'Isi keterangan alasan libur.']);
        }

        $deleteQuery = KbmHoliday::query()
            ->whereDate('holiday_date', $data['holiday_date'])
            ->where('academic_group_id', $academicId);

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
}
