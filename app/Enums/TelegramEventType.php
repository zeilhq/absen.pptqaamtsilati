<?php

namespace App\Enums;

enum TelegramEventType: string
{
    case LeaveSubmitted = 'leave_submitted';
    case LeaveDecided = 'leave_decided';
    case StudentAlfa = 'student_alfa';
    case TeacherAlfa = 'teacher_alfa';
    case KbmUnrecorded = 'kbm_unrecorded';
    case GroupChanged = 'group_changed';
    case ScheduleChanged = 'schedule_changed';
    case ReportExported = 'report_exported';
    case PromotionNotified = 'promotion_notified';
    case Digest = 'digest';
    case Test = 'test';

    public function label(): string
    {
        return match ($this) {
            self::LeaveSubmitted => 'Pengajuan Izin Pengajar',
            self::LeaveDecided => 'Keputusan Izin Pengajar',
            self::StudentAlfa => 'Santri Alfa',
            self::TeacherAlfa => 'Pengajar Alfa',
            self::KbmUnrecorded => 'KBM Belum Diabsen',
            self::GroupChanged => 'Perubahan Kelompok',
            self::ScheduleChanged => 'Perubahan Jam KBM',
            self::ReportExported => 'Ekspor Laporan PDF',
            self::PromotionNotified => 'Kenaikan Tingkat Santri',
            self::Digest => 'Ringkasan Berkala',
            self::Test => 'Pesan Uji',
        };
    }

    /**
     * Events that can be toggled from the admin settings screen.
     *
     * @return array<int, self>
     */
    public static function toggleable(): array
    {
        return [
            self::LeaveSubmitted,
            self::LeaveDecided,
            self::StudentAlfa,
            self::TeacherAlfa,
            self::KbmUnrecorded,
            self::GroupChanged,
            self::ScheduleChanged,
            self::ReportExported,
            self::PromotionNotified,
        ];
    }
}
