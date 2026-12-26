<?php

namespace App\Http\Controllers\Supervisor;

use App\Actions\DecideTeacherLeaveAction;
use App\Enums\ApprovalStatus;
use App\Enums\AttendanceSource;
use App\Http\Controllers\Controller;
use App\Models\TeacherAttendance;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class LeaveRequestController extends Controller
{
    public function index(Request $request): Response
    {
        $filter = $request->query('status', 'pending');

        $requests = TeacherAttendance::query()
            ->with(['teacher.academicGroups', 'schedule', 'inputter', 'approver', 'waLogs'])
            ->where('source', AttendanceSource::AcademicRequest)
            ->when(
                in_array($filter, ['pending', 'approved', 'rejected'], true),
                fn ($query) => $query->where('approval_status', $filter),
            )
            ->orderByDesc('attendance_date')
            ->orderByDesc('id')
            ->limit(100)
            ->get()
            ->map(fn (TeacherAttendance $a): array => [
                'id' => $a->id,
                'teacher' => $a->teacher?->name,
                'academic_groups' => $a->teacher?->academicGroups->pluck('name')->implode(', ') ?: '-',
                'date' => $a->attendance_date?->toDateString(),
                'time' => $a->schedule?->timeRange(),
                'reason' => $a->reason,
                'status' => $a->status->value,
                'approval_status' => $a->approval_status->value,
                'approval_label' => $a->approval_status->label(),
                'inputter' => $a->inputter?->name,
                'approver' => $a->approver?->name,
                'approval_notes' => $a->approval_notes,
                'created_at' => $a->created_at?->toIso8601String(),
                'wa' => $a->waSummary(),
            ])->all();

        $base = TeacherAttendance::query()->where('source', AttendanceSource::AcademicRequest);
        $baseUrl = $request->user()?->role->value === 'admin'
            ? '/admin/leave-requests'
            : '/supervisor/leave-requests';

        return Inertia::render('supervisor/LeaveRequests', [
            'baseUrl' => $baseUrl,
            'requests' => $requests,
            'statusFilter' => $filter,
            'counts' => [
                'pending' => (clone $base)->where('approval_status', ApprovalStatus::Pending)->count(),
                'approved' => (clone $base)->where('approval_status', ApprovalStatus::Approved)->count(),
                'rejected' => (clone $base)->where('approval_status', ApprovalStatus::Rejected)->count(),
            ],
        ]);
    }

    public function decide(Request $request, TeacherAttendance $teacherAttendance, DecideTeacherLeaveAction $action): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected'])],
            'notes' => ['nullable', 'string', 'max:500', 'required_if:decision,rejected'],
        ], [
            'notes.required_if' => 'Catatan wajib diisi saat menolak pengajuan izin.',
        ]);

        try {
            $action->handle($teacherAttendance, $data['decision'], $data['notes'] ?? null, $request->user());
        } catch (DomainException $e) {
            return back()->withErrors(['decision' => $e->getMessage()]);
        }

        return back()->with(
            'success',
            $data['decision'] === 'approved' ? 'Pengajuan izin disetujui.' : 'Pengajuan izin ditolak.',
        );
    }

    public function revert(TeacherAttendance $teacherAttendance): RedirectResponse
    {
        if ($teacherAttendance->source !== AttendanceSource::AcademicRequest) {
            return back()->withErrors(['decision' => 'Hanya pengajuan izin dari Akademik yang dapat dibatalkan keputusannya.']);
        }

        if ($teacherAttendance->approval_status === ApprovalStatus::Pending) {
            return back()->withErrors(['decision' => 'Pengajuan izin ini masih menunggu ACC.']);
        }

        $teacherAttendance->update([
            'approval_status' => ApprovalStatus::Pending,
            'approval_notes' => null,
            'approved_by' => null,
        ]);

        return back()->with('success', 'Keputusan izin dibatalkan dan dikembalikan ke Menunggu ACC.');
    }
}
