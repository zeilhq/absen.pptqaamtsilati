<?php

namespace App\Http\Controllers\Akademik;

use App\Enums\ApprovalStatus;
use App\Enums\AttendanceSource;
use App\Enums\AttendanceStatus;
use App\Enums\DayOfWeek;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\TeacherAttendance;
use App\Models\User;
use App\Services\EffectiveSchedule;
use App\Services\Telegram\TelegramNotifier;
use App\Services\WhatsApp\WhatsAppNotifier;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class TeacherLeaveController extends Controller
{
    public function index(Request $request, EffectiveSchedule $effective): Response
    {
        $user = $request->user();
        $teachers = $this->eligibleTeachers($user);

        $schedulesByTeacher = [];
        foreach ($teachers as $teacher) {
            $options = [];
            foreach (DayOfWeek::cases() as $day) {
                $date = CarbonImmutable::now()->startOfWeek()->addDays($day->value - 1);
                foreach ($effective->forTeacherOnDate($teacher, $date) as $schedule) {
                    $options[$schedule->id] ??= [
                        'id' => $schedule->id,
                        'day' => $day->label(),
                        'time' => $schedule->timeRange(),
                        'academic' => $schedule->academicGroup?->name,
                    ];
                }
            }
            $schedulesByTeacher[$teacher->id] = array_values($options);
        }

        $history = TeacherAttendance::query()
            ->with(['teacher:id,name', 'schedule:id,start_time,end_time', 'approver:id,name', 'waLogs'])
            ->where('source', AttendanceSource::AcademicRequest)
            ->where('input_by', $user->id)
            ->orderByDesc('attendance_date')
            ->orderByDesc('id')
            ->limit(40)
            ->get()
            ->map(fn (TeacherAttendance $a): array => [
                'id' => $a->id,
                'teacher' => $a->teacher?->name,
                'is_self' => $a->teacher_id === $user->id,
                'date' => $a->attendance_date?->toDateString(),
                'time' => $a->schedule?->timeRange(),
                'reason' => $a->reason,
                'approval_status' => $a->approval_status->value,
                'approval_label' => $a->approval_status->label(),
                'approver' => $a->approver?->name,
                'approval_notes' => $a->approval_notes,
                'created_at' => $a->created_at?->toIso8601String(),
                'wa' => $a->waSummary(),
            ])->all();

        return Inertia::render('akademik/TeacherLeave', [
            'teachers' => $teachers->map(fn (User $teacher): array => [
                'id' => $teacher->id,
                'name' => $teacher->name,
                'is_self' => $teacher->id === $user->id,
                'role' => $teacher->role->label(),
            ])->values()->all(),
            'schedulesByTeacher' => $schedulesByTeacher,
            'history' => $history,
            'waEnabled' => (bool) config('services.whatsapp.enabled'),
        ]);
    }

    public function store(Request $request, EffectiveSchedule $effective, WhatsAppNotifier $wa, TelegramNotifier $telegram): RedirectResponse
    {
        $user = $request->user();
        $eligibleIds = $this->eligibleTeachers($user)->pluck('id')->all();

        $data = $request->validate([
            'teacher_id' => ['required', 'integer', 'in:'.implode(',', $eligibleIds)],
            'kbm_schedule_id' => ['nullable', 'integer', 'exists:kbm_schedules,id'],
            'attendance_date' => ['required', 'date'],
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ], [
            'teacher_id.in' => 'Pengajar tidak termasuk dalam kelompok akademik Anda.',
            'reason.required' => 'Alasan izin wajib diisi.',
        ]);

        $teacher = User::query()->findOrFail($data['teacher_id']);
        $dateString = CarbonImmutable::parse($data['attendance_date'])->toDateString();
        $scheduleId = $data['kbm_schedule_id'] ?? null;

        if ($scheduleId !== null) {
            $effectiveIds = $effective->forTeacherOnDate($teacher, CarbonImmutable::parse($dateString))->pluck('id')->all();

            if (! in_array((int) $scheduleId, $effectiveIds, true)) {
                throw ValidationException::withMessages([
                    'kbm_schedule_id' => 'Jadwal tidak berlaku untuk pengajar ini pada tanggal tersebut.',
                ]);
            }

            if (TeacherAttendance::query()
                ->where('teacher_id', $teacher->id)
                ->where('kbm_schedule_id', $scheduleId)
                ->whereDate('attendance_date', $dateString)
                ->where('approval_status', '!=', ApprovalStatus::Rejected->value)
                ->exists()) {
                throw ValidationException::withMessages([
                    'kbm_schedule_id' => 'Sudah ada pengajuan/absensi untuk jadwal dan tanggal tersebut.',
                ]);
            }
        }

        $attendance = TeacherAttendance::query()->create([
            'teacher_id' => $teacher->id,
            'kbm_schedule_id' => $scheduleId,
            'attendance_date' => $dateString,
            'status' => AttendanceStatus::Izin,
            'reason' => trim($data['reason']),
            'source' => AttendanceSource::AcademicRequest,
            'approval_status' => ApprovalStatus::Pending,
            'input_by' => $user->id,
        ]);

        $wa->teacherLeaveRequested($attendance);
        $telegram->teacherLeaveSubmitted($attendance);

        return back()->with('success', 'Pengajuan izin pengajar terkirim dan menunggu ACC Supervisor.');
    }

    /**
     * @return Collection<int, User>
     */
    private function eligibleTeachers(User $akademik): Collection
    {
        $groupIds = $akademik->academicGroupIds();

        $teachers = User::query()
            ->where('role', UserRole::Pengajar)
            ->where('is_active', true)
            ->when($groupIds !== [], fn ($query) => $query->whereHas('academicGroups', fn ($q) => $q->whereIn('academic_groups.id', $groupIds)))
            ->orderBy('name')
            ->get(['id', 'name', 'role']);

        if (! $teachers->contains('id', $akademik->id)) {
            $teachers = $teachers->prepend($akademik);
        }

        return $teachers->values();
    }
}
