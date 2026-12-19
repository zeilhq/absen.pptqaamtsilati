<?php

namespace App\Services\WhatsApp;

use App\Enums\UserRole;
use App\Enums\WaEventType;
use App\Enums\WaNotificationStatus;
use App\Jobs\SendWaNotificationJob;
use App\Models\KbmSchedule;
use App\Models\StudentAttendance;
use App\Models\TeacherAttendance;
use App\Models\TeachingGroup;
use App\Models\User;
use App\Models\WaNotificationLog;
use App\Support\Fmt;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Throwable;

final class WhatsAppNotifier
{
    public function teacherLeaveRequested(TeacherAttendance $attendance): void
    {
        $attendance->loadMissing(['teacher.academicGroups', 'schedule', 'inputter']);

        $teacher = $attendance->teacher;
        $academicGroups = $teacher->academicGroups->pluck('name')->implode(', ') ?: '-';
        $self = $attendance->input_by === $attendance->teacher_id;

        $message = "*Permohonan Izin Pengajar — Menunggu ACC*\n"
            ."Pengajar: {$teacher->name}\n"
            ."Kelompok Akademik: {$academicGroups}\n"
            .'Jadwal: '.Fmt::schedule($attendance->attendance_date, $attendance->schedule)."\n"
            .'Alasan: '.($attendance->reason ?: '-')."\n"
            .'Diajukan oleh: '.($attendance->inputter?->name ?? '-').($self ? ' (izin mandiri)' : '')."\n"
            .'Status: Menunggu ACC';

        $this->dispatchToSupervisors(WaEventType::TeacherLeaveRequested, "teacher_leave:{$attendance->id}", $message, $attendance);
    }

    public function studentAlfa(StudentAttendance $attendance): void
    {
        $attendance->loadMissing(['student', 'teachingGroup.teacher', 'schedule']);

        $group = $attendance->teachingGroup;

        $message = "*Pemberitahuan Alfa Santri*\n"
            ."Santri: {$attendance->student->name} (NIS {$attendance->student->nis})\n"
            .'Kelompok Pengajar: '.($group?->name ?? '-')."\n"
            .'Pengajar: '.($group?->teacher?->name ?? '-')."\n"
            .'Jadwal: '.Fmt::schedule($attendance->attendance_date, $attendance->schedule)."\n"
            ."Catatan sesi: {$attendance->notes}";

        $this->dispatchToSupervisors(WaEventType::StudentAlfa, "student_alfa:{$attendance->id}", $message, $attendance);
    }

    public function kbmNotRecorded(KbmSchedule $schedule, TeachingGroup $group, User $teacher, CarbonInterface $date): void
    {
        $message = "*KBM Belum Diabsen*\n"
            ."Pengajar: {$teacher->name}\n"
            ."Kelompok: {$group->name}\n"
            .'Jadwal: '.Fmt::schedule($date, $schedule)."\n"
            .'Status: Belum ada absensi santri';

        $dedup = "kbm_unrecorded:{$schedule->id}:{$group->id}:".$date->toDateString();

        $this->dispatchToSupervisors(WaEventType::KbmUnrecorded, $dedup, $message);
    }

    private function dispatchToSupervisors(WaEventType $event, string $dedupBase, string $message, ?Model $notifiable = null): void
    {
        try {
            if (! config('services.whatsapp.enabled')) {
                return;
            }

            $supervisors = User::query()
                ->active()
                ->where('role', UserRole::Supervisor)
                ->whereNotNull('wa_number')
                ->where('wa_number', '!=', '')
                ->get();

            $base = [
                'event_type' => $event->value,
                'notifiable_type' => $notifiable?->getMorphClass(),
                'notifiable_id' => $notifiable?->getKey(),
                'message' => $message,
                'queued_at' => now(),
            ];

            if ($supervisors->isEmpty()) {
                WaNotificationLog::query()->firstOrCreate(
                    ['dedup_key' => $dedupBase.':none'],
                    [...$base, 'status' => WaNotificationStatus::Failed->value, 'error_message' => 'Tidak ada supervisor dengan nomor WhatsApp', 'failed_at' => now()],
                );

                return;
            }

            foreach ($supervisors as $supervisor) {
                $log = WaNotificationLog::query()->firstOrCreate(
                    ['dedup_key' => $dedupBase.':'.$supervisor->id],
                    [...$base, 'recipient_user_id' => $supervisor->id, 'recipient_phone' => $supervisor->wa_number, 'status' => WaNotificationStatus::Pending->value],
                );

                if ($log->wasRecentlyCreated) {
                    SendWaNotificationJob::dispatch($log->id);
                }
            }
        } catch (Throwable $e) {
            report($e);
        }
    }
}
