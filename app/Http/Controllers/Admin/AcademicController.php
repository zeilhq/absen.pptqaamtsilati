<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DayOfWeek;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AcademicGroup;
use App\Models\AcademicLevel;
use App\Models\KbmSchedule;
use App\Models\StudentAttendance;
use App\Models\User;
use App\Support\Period;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AcademicController extends Controller
{
    public function index(Request $request): Response
    {
        $period = Period::fromRequest($request);
        $academicFilter = $request->integer('academic_group_id') ?: null;

        $rows = StudentAttendance::query()
            ->join('teaching_groups', 'teaching_groups.id', '=', 'student_attendances.teaching_group_id')
            ->whereBetween('student_attendances.attendance_date', [$period->startBound(), $period->endBound()])
            ->whereNotNull('teaching_groups.academic_group_id')
            ->when($academicFilter, fn ($q) => $q->where('teaching_groups.academic_group_id', $academicFilter))
            ->selectRaw('teaching_groups.academic_group_id as academic_group_id')
            ->selectRaw('sum(case when student_attendances.status = ? then 1 else 0 end) as hadir', ['hadir'])
            ->selectRaw('sum(case when student_attendances.status = ? then 1 else 0 end) as alfa', ['alfa'])
            ->selectRaw('sum(case when student_attendances.status = ? then 1 else 0 end) as izin', ['izin'])
            ->selectRaw("sum(case when student_attendances.status = 'hadir' and student_attendances.setoran is not null and trim(student_attendances.setoran) <> '' then 1 else 0 end) as with_setoran")
            ->groupBy('teaching_groups.academic_group_id')
            ->get()
            ->keyBy('academic_group_id');

        $leaders = User::query()
            ->where('role', UserRole::Akademik)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        return Inertia::render('admin/Academics', [
            'period' => $period->toArray(),
            'leaders' => $leaders->all(),
            'academics' => AcademicGroup::query()
                ->with(['leader:id,name', 'levels', 'teachers' => fn ($q) => $q->orderBy('name')])
                ->withCount(['teachingGroups', 'currentStudents'])
                ->when($academicFilter, fn ($q) => $q->where('id', $academicFilter))
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get()
                ->map(function (AcademicGroup $group) use ($rows): array {
                    $row = $rows->get($group->id);
                    $hadir = (int) ($row->hadir ?? 0);
                    $alfa = (int) ($row->alfa ?? 0);
                    $izin = (int) ($row->izin ?? 0);
                    $withSetoran = (int) ($row->with_setoran ?? 0);
                    $total = $hadir + $alfa + $izin;

                    return [
                        'id' => $group->id,
                        'name' => $group->name,
                        'code' => $group->code,
                        'description' => $group->description,
                        'leader_id' => $group->leader_id,
                        'leader' => $group->leader?->name,
                        'sort_order' => $group->sort_order,
                        'teaching_groups_count' => $group->teaching_groups_count,
                        'students_count' => $group->current_students_count,
                        'levels' => $group->levels->map(fn (AcademicLevel $level): array => [
                            'id' => $level->id,
                            'name' => $level->name,
                            'order' => $level->order,
                        ])->all(),
                        'teachers' => $group->teachers->map(fn (User $teacher): array => [
                            'id' => $teacher->id,
                            'name' => $teacher->name,
                            'role' => $teacher->role->value,
                            'role_label' => $teacher->role->label(),
                            'is_own_group' => (bool) $teacher->pivot->is_own_group,
                        ])->values()->all(),
                        'quality' => [
                            'hadir' => $hadir,
                            'alfa' => $alfa,
                            'izin' => $izin,
                            'total' => $total,
                            'hadir_percentage' => $total > 0 ? round($hadir / $total * 100, 1) : 0.0,
                            'setoran' => $withSetoran,
                            'setoran_percentage' => $hadir > 0 ? round($withSetoran / $hadir * 100, 1) : 0.0,
                            'rajin_hadir' => $total > 0 && ($hadir / $total) >= 0.75,
                            'rajin_setoran' => $hadir > 0 && ($withSetoran / $hadir) >= 0.6,
                        ],
                    ];
                })->all(),
            'teachers' => User::query()
                ->whereIn('role', [UserRole::Pengajar->value, UserRole::Akademik->value])
                ->orderBy('name')
                ->get(['id', 'name', 'role'])
                ->map(fn (User $user): array => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'role' => $user->role->value,
                    'role_label' => $user->role->label(),
                ])->all(),
            'schedules' => KbmSchedule::query()
                ->whereNotNull('academic_group_id')
                ->when($academicFilter, fn ($q) => $q->where('academic_group_id', $academicFilter))
                ->orderBy('day_of_week')
                ->orderBy('start_time')
                ->get()
                ->map(fn (KbmSchedule $s): array => [
                    'id' => $s->id,
                    'academic_group_id' => $s->academic_group_id,
                    'day_of_week' => $s->day_of_week,
                    'day_label' => DayOfWeek::tryFrom($s->day_of_week)?->label() ?? '-',
                    'start_time' => substr($s->start_time, 0, 5),
                    'end_time' => substr($s->end_time, 0, 5),
                    'time' => $s->timeRange(),
                ])->all(),
            'days' => DayOfWeek::options(),
        ]);
    }

    public function update(Request $request, AcademicGroup $academicGroup): RedirectResponse
    {
        $data = $request->validate([
            'leader_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', 'akademik')],
            'description' => ['nullable', 'string', 'max:500'],
            'code' => ['nullable', 'string', 'max:30'],
        ]);

        $academicGroup->update($data);

        return back()->with('success', 'Data akademik berhasil diperbarui.');
    }

    public function storeLevel(Request $request, AcademicGroup $academicGroup): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'order' => ['nullable', 'integer', 'min:0'],
        ]);

        $academicGroup->levels()->create([
            'name' => $data['name'],
            'order' => $data['order'] ?? ($academicGroup->levels()->max('order') + 1),
        ]);

        return back()->with('success', 'Sub-level berhasil ditambahkan.');
    }

    public function updateLevel(Request $request, AcademicLevel $level): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'order' => ['nullable', 'integer', 'min:0'],
        ]);

        $level->update($data);

        return back()->with('success', 'Sub-level berhasil diperbarui.');
    }

    public function destroyLevel(AcademicLevel $level): RedirectResponse
    {
        if ($level->students()->exists() || $level->teachingGroups()->exists()) {
            return back()->with('error', 'Sub-level masih dipakai santri atau kelompok pengajar.');
        }

        $level->delete();

        return back()->with('success', 'Sub-level berhasil dihapus.');
    }
}
