<?php

namespace App\Services\Telegram;

use App\Enums\TelegramDeliveryMode;
use App\Enums\TelegramEventType;
use App\Enums\TelegramLogStatus;
use App\Jobs\SendTelegramNotificationJob;
use App\Models\KbmSchedule;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\StudentPromotion;
use App\Models\TeacherAttendance;
use App\Models\TeachingGroup;
use App\Models\TelegramNotificationLog;
use App\Models\TelegramSetting;
use App\Models\User;
use App\Support\Fmt;
use App\Support\Period;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Throwable;

final class TelegramNotifier
{
    /**
     * Catat notifikasi lalu (mode real-time) dispatch job. Tidak pernah melempar exception.
     *
     * @param  array<string, mixed>  $payload  payload.digest_line dipakai untuk ringkasan berkala
     * @param  array<int, string>  $extraChatIds  tujuan tambahan (mis. Ketua Akademik terkait)
     */
    public function notify(TelegramEventType $event, string $dedupKey, string $html, array $payload = [], ?Model $notifiable = null, array $extraChatIds = []): void
    {
        try {
            if (! config('services.telegram.enabled')) {
                return;
            }

            $settings = TelegramSetting::current();

            if (! $settings->enabled || ! $settings->wants($event)) {
                return;
            }

            $extraChatIds = array_values(array_filter(array_map('trim', $extraChatIds)));

            $base = [
                'event_type' => $event->value,
                'message' => $html,
                'payload' => $payload,
                'notifiable_type' => $notifiable?->getMorphClass(),
                'notifiable_id' => $notifiable?->getKey(),
                'queued_at' => now(),
            ];

            if ($settings->usesDigest()) {
                TelegramNotificationLog::query()->firstOrCreate(
                    ['dedup_key' => $dedupKey.':digest'],
                    [...$base, 'delivery_mode' => TelegramDeliveryMode::Digest->value, 'status' => TelegramLogStatus::Pending->value],
                );

                return;
            }

            $chatIds = array_values(array_unique([...$settings->chatIds(), ...$extraChatIds]));

            if ($chatIds === []) {
                TelegramNotificationLog::query()->firstOrCreate(
                    ['dedup_key' => $dedupKey.':nochat'],
                    [...$base, 'delivery_mode' => TelegramDeliveryMode::Realtime->value, 'status' => TelegramLogStatus::Failed->value, 'error_message' => 'Chat ID admin belum diatur', 'failed_at' => now()],
                );

                return;
            }

            foreach ($chatIds as $chatId) {
                $log = TelegramNotificationLog::query()->firstOrCreate(
                    ['dedup_key' => $dedupKey.':'.$chatId],
                    [...$base, 'delivery_mode' => TelegramDeliveryMode::Realtime->value, 'chat_id' => $chatId, 'status' => TelegramLogStatus::Pending->value],
                );

                if ($log->wasRecentlyCreated) {
                    try {
                        SendTelegramNotificationJob::dispatchSync($log->id);
                    } catch (Throwable $e) {
                        $log->update([
                            'status' => TelegramLogStatus::Failed,
                            'failed_at' => now(),
                            'error_message' => mb_substr($e->getMessage(), 0, 500),
                        ]);
                        report($e);
                    }
                }
            }
        } catch (Throwable $e) {
            report($e);
        }
    }

    public function teacherLeaveSubmitted(TeacherAttendance $attendance): void
    {
        $attendance->loadMissing(['teacher.academicGroups', 'schedule', 'inputter']);

        $teacher = $attendance->teacher;
        $groups = $teacher->academicGroups->pluck('name')->implode(', ') ?: '-';
        $self = $attendance->input_by === $attendance->teacher_id;
        $schedule = Fmt::schedule($attendance->attendance_date, $attendance->schedule);
        $requester = ($attendance->inputter?->name ?? '-').($self ? ' (izin mandiri)' : '');

        $html = '<b>Pengajuan Izin Pengajar — Menunggu ACC</b>'."\n"
            .'Pengajar: '.e($teacher->name)."\n"
            .'Kelompok Akademik: '.e($groups)."\n"
            .'Jadwal: '.e($schedule)."\n"
            .'Alasan: '.e($attendance->reason ?: '-')."\n"
            .'Diajukan oleh: '.e($requester)."\n"
            .'Status: <b>Menunggu ACC</b>';

        $this->notify(
            TelegramEventType::LeaveSubmitted,
            "leave_submitted:{$attendance->id}",
            $html,
            ['digest_line' => e($teacher->name).' — '.e($schedule).' — menunggu ACC'],
            $attendance,
        );
    }

    public function teacherLeaveDecided(TeacherAttendance $attendance): void
    {
        $attendance->loadMissing(['teacher', 'schedule', 'approver']);

        $approved = $attendance->approval_status->value === 'approved';
        $schedule = Fmt::schedule($attendance->attendance_date, $attendance->schedule);

        $html = '<b>Keputusan Izin Pengajar — '.($approved ? 'Disetujui' : 'Ditolak').'</b>'."\n"
            .'Pengajar: '.e($attendance->teacher?->name ?? '-')."\n"
            .'Jadwal: '.e($schedule)."\n"
            .'Diputuskan oleh: '.e($attendance->approver?->name ?? '-')."\n"
            .'Catatan: '.e($attendance->approval_notes ?: '-');

        $this->notify(
            TelegramEventType::LeaveDecided,
            "leave_decided:{$attendance->id}",
            $html,
            ['digest_line' => 'Izin '.e($attendance->teacher?->name ?? '-').' '.($approved ? 'disetujui' : 'ditolak').' — '.e($schedule)],
            $attendance,
        );
    }

    public function studentAlfa(StudentAttendance $attendance): void
    {
        $attendance->loadMissing(['student', 'teachingGroup.teacher', 'schedule']);

        $group = $attendance->teachingGroup;
        $schedule = Fmt::schedule($attendance->attendance_date, $attendance->schedule);

        $html = '<b>Santri Tercatat Alfa</b>'."\n"
            .'Santri: '.e($attendance->student->name).' (NIS '.e($attendance->student->nis).')'."\n"
            .'Kelompok Pengajar: '.e($group?->name ?? '-')."\n"
            .'Pengajar: '.e($group?->teacher?->name ?? '-')."\n"
            .'Jadwal: '.e($schedule)."\n"
            .'Catatan: '.e($attendance->notes);

        $this->notify(
            TelegramEventType::StudentAlfa,
            "student_alfa:{$attendance->id}",
            $html,
            ['digest_line' => e($attendance->student->name).' ('.e($group?->name ?? '-').') alfa — '.e($schedule)],
            $attendance,
        );
    }

    public function teacherAlfa(TeacherAttendance $attendance): void
    {
        $attendance->loadMissing(['teacher', 'schedule']);

        $schedule = Fmt::schedule($attendance->attendance_date, $attendance->schedule);
        $html = '<b>Pengajar Tercatat Alfa</b>'."\n"
            .'Pengajar: '.e($attendance->teacher?->name ?? '-')."\n"
            .'Jadwal: '.e($schedule)."\n"
            .'Catatan: '.e($attendance->reason);

        $this->notify(
            TelegramEventType::TeacherAlfa,
            "teacher_alfa:{$attendance->id}",
            $html,
            ['digest_line' => e($attendance->teacher?->name ?? '-').' alfa — '.e($schedule)],
            $attendance,
        );
    }

    public function kbmNotRecorded(KbmSchedule $schedule, TeachingGroup $group, User $teacher, CarbonInterface $date): void
    {
        $scheduleText = Fmt::schedule($date, $schedule);

        $html = '<b>KBM Belum Diabsen</b>'."\n"
            .'Pengajar: '.e($teacher->name)."\n"
            .'Kelompok: '.e($group->name)."\n"
            .'Jadwal: '.e($scheduleText);

        $this->notify(
            TelegramEventType::KbmUnrecorded,
            "kbm_unrecorded:{$schedule->id}:{$group->id}:".$date->toDateString(),
            $html,
            ['digest_line' => e($group->name).' ('.e($teacher->name).') — '.e($scheduleText).' belum diabsen'],
        );
    }

    public function groupChanged(string $signature, string $line, User $actor): void
    {
        $changedAt = now()->locale('id')->translatedFormat('l, j F Y H:i').' WIB';
        $actorLabel = $actor->name.' ('.$actor->role->label().')';

        $html = '<b>Perubahan Pembagian Kelompok</b>'."\n"
            .'Perubahan: '.e($line)."\n"
            .'Diubah oleh: '.e($actorLabel)."\n"
            .'Waktu: '.e($changedAt);

        $this->notify(
            TelegramEventType::GroupChanged,
            "group:{$signature}",
            $html,
            ['digest_line' => e($line).' — oleh '.e($actorLabel).' ('.e($changedAt).')'],
        );
    }

    public function scheduleChanged(string $signature, string $line, User $actor): void
    {
        $changedAt = now()->locale('id')->translatedFormat('l, j F Y H:i').' WIB';
        $actorLabel = $actor->name.' ('.$actor->role->label().')';

        $html = '<b>Perubahan Jam KBM</b>'."\n"
            .'Perubahan: '.e($line)."\n"
            .'Diubah oleh: '.e($actorLabel)."\n"
            .'Waktu: '.e($changedAt);

        $this->notify(
            TelegramEventType::ScheduleChanged,
            "schedule:{$signature}",
            $html,
            ['digest_line' => e($line).' — oleh '.e($actorLabel).' ('.e($changedAt).')'],
        );
    }

    public function promotionNotified(StudentPromotion $promotion): void
    {
        $promotion->loadMissing(['student', 'fromAcademicGroup', 'toAcademicGroup.leader']);

        $html = '<b>Pemberitahuan Kenaikan Tingkat</b>'."\n"
            .'Santri: '.e($promotion->student?->name ?? '-').' (NIS '.e($promotion->student?->nis ?? '-').')'."\n"
            .'Asal: '.e($promotion->fromAcademicGroup?->name ?? '-')."\n"
            .'Tujuan: '.e($promotion->toAcademicGroup?->name ?? '-')."\n"
            .'Ketua Akademik Tujuan: '.e($promotion->toAcademicGroup?->leader?->name ?? '-')."\n"
            .'Status: <b>Siap ditindaklanjuti</b>';

        $leaderChatId = trim((string) $promotion->toAcademicGroup?->leader?->telegram_chat_id);

        $this->notify(
            TelegramEventType::PromotionNotified,
            "promotion:{$promotion->id}:".substr(sha1((string) $promotion->promoted_at), 0, 8),
            $html,
            ['digest_line' => 'Kenaikan '.e($promotion->student?->name ?? '-').' → '.e($promotion->toAcademicGroup?->name ?? '-')],
            $promotion,
            $leaderChatId !== '' ? [$leaderChatId] : [],
        );
    }

    public function reportExported(Student $student, Period $period, User $actor): void
    {
        $dedup = 'report:'.$student->id.':'.$actor->id.':'.$period->mode.':'.($period->isYearly() ? $period->year : $period->month.'-'.$period->year).':'.now()->format('YmdHis');

        $html = '<b>Ekspor Laporan PDF Santri</b>'."\n"
            .'Santri: '.e($student->name).' (NIS '.e($student->nis).')'."\n"
            .'Periode: '.e($period->label())."\n"
            .'Diunduh oleh: '.e($actor->name).' ('.e($actor->role->label()).')';

        $this->notify(
            TelegramEventType::ReportExported,
            $dedup,
            $html,
            ['digest_line' => e($student->name).' — '.e($period->label()).' — oleh '.e($actor->name)],
            $student,
        );
    }
}
