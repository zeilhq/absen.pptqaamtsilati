<?php

namespace App\Http\Controllers\Attendance;

use App\Actions\RecordStudentAttendanceAction;
use App\Http\Controllers\Controller;
use App\Services\AttendancePanelBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StudentAttendanceController extends Controller
{
    public function index(Request $request, AttendancePanelBuilder $panel): Response
    {
        return Inertia::render(
            'shared/StudentAttendance',
            $panel->studentPanel($request, $request->user()),
        );
    }

    public function store(Request $request, RecordStudentAttendanceAction $action): RedirectResponse
    {
        $action->handle($request->all(), $request->user());

        return back()->with('success', 'Absensi santri berhasil disimpan.');
    }
}
