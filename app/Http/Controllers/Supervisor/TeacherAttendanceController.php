<?php

namespace App\Http\Controllers\Supervisor;

use App\Actions\RecordTeacherAttendanceAction;
use App\Http\Controllers\Controller;
use App\Services\AttendancePanelBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TeacherAttendanceController extends Controller
{
    public function index(Request $request, AttendancePanelBuilder $panel): Response
    {
        return Inertia::render(
            'supervisor/TeacherAttendance',
            $panel->teacherPanel($request, $request->user()),
        );
    }

    public function store(Request $request, RecordTeacherAttendanceAction $action): RedirectResponse
    {
        $action->handle($request->all(), $request->user());

        return back()->with('success', 'Absensi pengajar berhasil disimpan.');
    }
}
