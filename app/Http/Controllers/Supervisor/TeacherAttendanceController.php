<?php

namespace App\Http\Controllers\Supervisor;

use App\Actions\RecordTeacherAttendanceAction;
use App\Http\Controllers\Controller;
use App\Models\AcademicGroup;
use App\Services\AttendancePanelBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TeacherAttendanceController extends Controller
{
    public function index(Request $request, AttendancePanelBuilder $panel): Response
    {
        $academicId = $request->integer('academic_group_id')
            ?: AcademicGroup::query()->orderBy('sort_order')->orderBy('name')->value('id');

        return Inertia::render(
            'supervisor/TeacherAttendance',
            $panel->teacherPanel($request, $request->user(), $academicId ? (int) $academicId : null),
        );
    }

    public function store(Request $request, RecordTeacherAttendanceAction $action): RedirectResponse
    {
        $action->handle($request->all(), $request->user());

        return back()->with('success', 'Absensi pengajar berhasil disimpan.');
    }
}
