<?php

use App\Jobs\SendTelegramNotificationJob;
use App\Jobs\SendWaNotificationJob;
use App\Models\KbmSchedule;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\TeachingGroup;
use App\Models\TelegramNotificationLog;
use App\Models\User;
use App\Models\WaNotificationLog;
use Carbon\Carbon;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    Carbon::setTestNow('2026-12-17 10:00:00'); // Kamis
});

afterEach(function () {
    Carbon::setTestNow();
});

function unrecordedKbmContext(): array
{
    config([
        'services.whatsapp.enabled' => true,
        'services.whatsapp.unrecorded.enabled' => true,
        'services.whatsapp.unrecorded.grace_minutes' => 15,
        'services.telegram.enabled' => true,
        'services.telegram.admin_chat_id' => '-100123',
    ]);

    $supervisor = User::factory()->supervisor()->withWa('081234567890')->create();
    $teacher = User::factory()->pengajar()->create();
    $group = TeachingGroup::factory()->create(['teacher_id' => $teacher->id]);
    $student = Student::factory()->create();
    $group->students()->attach($student->id);

    // Kamis 08:00-09:00, sudah lewat toleransi 15 menit pada 10:00.
    $schedule = KbmSchedule::factory()->create([
        'teacher_id' => null,
        'day_of_week' => 4,
        'start_time' => '08:00:00',
        'end_time' => '09:00:00',
    ]);

    return compact('supervisor', 'teacher', 'group', 'student', 'schedule');
}

test('command mengirim notifikasi WA dan Telegram untuk sesi KBM yang belum diabsen', function () {
    Queue::fake();
    $context = unrecordedKbmContext();

    $this->artisan('kbm:notify-unrecorded')->assertSuccessful();

    expect(WaNotificationLog::query()->where('event_type', 'kbm_unrecorded')->count())->toBe(1);
    expect(TelegramNotificationLog::query()->where('event_type', 'kbm_unrecorded')->count())->toBe(1);
    Queue::assertPushed(SendWaNotificationJob::class, 1);
    Queue::assertPushed(SendTelegramNotificationJob::class, 1);

    // Dijalankan ulang: dedup mencegah notifikasi ganda.
    $this->artisan('kbm:notify-unrecorded')->assertSuccessful();

    expect(WaNotificationLog::query()->where('event_type', 'kbm_unrecorded')->count())->toBe(1);
    expect(TelegramNotificationLog::query()->where('event_type', 'kbm_unrecorded')->count())->toBe(1);
    Queue::assertPushed(SendWaNotificationJob::class, 1);
    Queue::assertPushed(SendTelegramNotificationJob::class, 1);
});

test('sesi yang sudah memiliki absensi santri tidak dinotifikasi', function () {
    Queue::fake();
    $context = unrecordedKbmContext();

    StudentAttendance::factory()->create([
        'student_id' => $context['student']->id,
        'teaching_group_id' => $context['group']->id,
        'kbm_schedule_id' => $context['schedule']->id,
        'attendance_date' => '2026-12-17',
        'status' => 'hadir',
    ]);

    $this->artisan('kbm:notify-unrecorded')->assertSuccessful();

    expect(WaNotificationLog::query()->where('event_type', 'kbm_unrecorded')->count())->toBe(0);
    expect(TelegramNotificationLog::query()->where('event_type', 'kbm_unrecorded')->count())->toBe(0);
    Queue::assertNothingPushed();
});

test('sesi yang belum melewati batas waktu tidak dinotifikasi', function () {
    Queue::fake();
    $context = unrecordedKbmContext();
    $context['schedule']->update(['start_time' => '09:30:00', 'end_time' => '11:00:00']);

    $this->artisan('kbm:notify-unrecorded')->assertSuccessful();

    expect(WaNotificationLog::query()->count())->toBe(0);
    expect(TelegramNotificationLog::query()->count())->toBe(0);
    Queue::assertNothingPushed();
});
