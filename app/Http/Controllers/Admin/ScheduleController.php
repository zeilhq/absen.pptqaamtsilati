<?php

namespace App\Http\Controllers\Admin;

use App\Actions\DeleteScheduleAction;
use App\Actions\SaveScheduleAction;
use App\Enums\DayOfWeek;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AcademicGroup;
use App\Models\KbmSchedule;
use App\Models\TeachingGroup;
use App\Models\User;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ScheduleController extends Controller
{
    public function index(Request $request): Response
    {
        $academics = AcademicGroup::query()->orderBy('sort_order')->orderBy('name')->get(['id', 'name']);
        $selectedAcademicId = $request->integer('academic_group_id') ?: ($academics->first()?->id);

        return Inertia::render('admin/Schedules', [
            'selectedAcademicId' => $selectedAcademicId,
            'schedules' => KbmSchedule::query()
                ->with(['teacher:id,name', 'academicGroup:id,name'])
                ->orderBy('day_of_week')
                ->orderBy('start_time')
                ->get()
                ->map(fn (KbmSchedule $schedule): array => [
                    'id' => $schedule->id,
                    'teacher_id' => $schedule->teacher_id,
                    'teacher' => $schedule->teacher?->name,
                    'teaching_group_id' => $schedule->teaching_group_id,
                    'academic_group_id' => $schedule->academic_group_id,
                    'academic_group' => $schedule->academicGroup?->name,
                    'day_of_week' => $schedule->day_of_week,
                    'day_label' => DayOfWeek::tryFrom($schedule->day_of_week)?->label() ?? '-',
                    'start_time' => substr($schedule->start_time, 0, 5),
                    'end_time' => substr($schedule->end_time, 0, 5),
                    'is_custom' => $schedule->is_custom,
                ])->all(),
            'teachers' => User::query()
                ->where('role', UserRole::Pengajar)
                ->orderBy('name')
                ->get(['id', 'name'])
                ->all(),
            'groups' => TeachingGroup::query()->orderBy('name')->get(['id', 'name', 'teacher_id', 'academic_group_id'])->all(),
            'academics' => $academics->all(),
            'days' => DayOfWeek::options(),
        ]);
    }

    public function store(Request $request, SaveScheduleAction $action): RedirectResponse
    {
        try {
            $action->handle(null, $this->payload($request), $request->user());
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['schedule' => $e->getMessage()]);
        }

        return back()->with('success', 'Jadwal KBM berhasil ditambahkan.');
    }

    public function update(Request $request, KbmSchedule $schedule, SaveScheduleAction $action): RedirectResponse
    {
        try {
            $action->handle($schedule, $this->payload($request), $request->user());
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['schedule' => $e->getMessage()]);
        }

        return back()->with('success', 'Jadwal KBM berhasil diperbarui.');
    }

    public function destroy(Request $request, KbmSchedule $schedule, DeleteScheduleAction $action): RedirectResponse
    {
        try {
            $action->handle($schedule, $request->user());
        } catch (DomainException $e) {
            return back()->withErrors(['schedule' => $e->getMessage()]);
        }

        return back()->with('success', 'Jadwal KBM berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Request $request): array
    {
        return [
            'teacher_id' => $request->input('teacher_id') ?: null,
            'teaching_group_id' => $request->input('teaching_group_id') ?: null,
            'academic_group_id' => $request->input('academic_group_id') ?: null,
            'day_of_week' => $request->input('day_of_week'),
            'start_time' => $request->input('start_time'),
            'end_time' => $request->input('end_time'),
        ];
    }
}
