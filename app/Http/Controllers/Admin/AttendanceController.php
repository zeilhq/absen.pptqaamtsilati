<?php

namespace App\Http\Controllers\Admin;

use App\Actions\RecordStudentAttendanceAction;
use App\Actions\RecordTeacherAttendanceAction;
use App\Http\Controllers\Controller;
use App\Models\AcademicGroup;
use App\Services\AttendancePanelBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AttendanceController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/Attendance', [
            'academics' => AcademicGroup::query()->orderBy('sort_order')->orderBy('name')->get(['id', 'name']),
        ]);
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
        return Inertia::render(
            'supervisor/TeacherAttendance',
            $panel->teacherPanel($request, $request->user(), $request->integer('academic_group_id') ?: null),
        );
    }

    public function storePengajar(Request $request, RecordTeacherAttendanceAction $action): RedirectResponse
    {
        $action->handle($request->all(), $request->user());

        return back()->with('success', 'Absensi pengajar berhasil disimpan.');
    }
}
