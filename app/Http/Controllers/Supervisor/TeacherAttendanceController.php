<?php

namespace App\Http\Controllers\Supervisor;

use App\Actions\RecordTeacherAttendanceAction;
use App\Http\Controllers\Controller;
use App\Models\AcademicGroup;
use App\Models\TeachingGroup;
use App\Services\AttendancePanelBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TeacherAttendanceController extends Controller
{
    public function index(Request $request, AttendancePanelBuilder $panel): Response
    {
        $user = $request->user();
        $allowedIds = in_array($user->role->value, ['supervisor', 'akademik'], true)
            ? array_values(array_unique(array_map('intval', [
                ...$user->academicGroupIds(),
                ...$user->ledAcademicGroups()->pluck('id')->all(),
                ...TeachingGroup::query()->where('teacher_id', $user->id)->whereNotNull('academic_group_id')->pluck('academic_group_id')->all(),
                ...TeachingGroup::query()->whereHas('teachers', fn ($q) => $q->where('users.id', $user->id))->whereNotNull('academic_group_id')->pluck('academic_group_id')->all(),
            ])))
            : AcademicGroup::query()->pluck('id')->map(fn ($id): int => (int) $id)->all();

        $requestedId = $request->integer('academic_group_id') ?: null;
        $academicId = $requestedId && in_array($requestedId, $allowedIds, true)
            ? $requestedId
            : (AcademicGroup::query()
                ->whereIn('id', $allowedIds ?: [0])
                ->orderBy('sort_order')
                ->orderBy('name')
                ->value('id'));

        return Inertia::render(
            'supervisor/TeacherAttendance',
            $panel->teacherPanel($request, $user, $academicId ? (int) $academicId : null),
        );
    }

    public function store(Request $request, RecordTeacherAttendanceAction $action): RedirectResponse
    {
        $action->handle($request->all(), $request->user());

        return back()->with('success', 'Absensi pengajar berhasil disimpan.');
    }
}
