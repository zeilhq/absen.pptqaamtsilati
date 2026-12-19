<?php

use App\Enums\ApprovalStatus;
use App\Jobs\SendTelegramNotificationJob;
use App\Models\KbmSchedule;
use App\Models\TeacherAttendance;
use App\Models\TelegramSetting;
use App\Models\User;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    $this->withoutVite();
});

test('akademik dapat mengajukan izin pengajar untuk kelompoknya', function () {
    Queue::fake();
    config(['services.telegram.enabled' => true, 'services.telegram.admin_chat_id' => '123']);
    TelegramSetting::current()->update(['enabled' => true, 'chat_id' => '123']);

    $akademik = User::factory()->akademik()->create();
    $teacher = User::factory()->pengajar()->create();
    $schedule = KbmSchedule::factory()->create(['day_of_week' => 4]);

    $this->actingAs($akademik)
        ->post(route('akademik.leave-requests.store'), [
            'teacher_id' => $teacher->id,
            'kbm_schedule_id' => $schedule->id,
            'attendance_date' => '2026-12-17',
            'reason' => 'Sakit demam',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect(TeacherAttendance::count())->toBe(1);
    $leave = TeacherAttendance::first();
    expect($leave->approval_status)->toBe(ApprovalStatus::Pending);
    expect($leave->input_by)->toBe($akademik->id);
    Queue::assertPushed(SendTelegramNotificationJob::class);
});

test('supervisor dapat menyetujui izin pengajar', function () {
    Queue::fake();
    $supervisor = User::factory()->supervisor()->create();
    $leave = TeacherAttendance::factory()->academicRequest()->create();

    $this->actingAs($supervisor)
        ->post(route('supervisor.leave-requests.decide', $leave), [
            'decision' => 'approved',
            'notes' => 'Silakan istirahat',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($leave->fresh()->approval_status)->toBe(ApprovalStatus::Approved);
    expect($leave->fresh()->approved_by)->toBe($supervisor->id);
});

test('supervisor wajib mengisi catatan saat menolak izin', function () {
    $supervisor = User::factory()->supervisor()->create();
    $leave = TeacherAttendance::factory()->academicRequest()->create();

    $this->actingAs($supervisor)
        ->from(route('supervisor.leave-requests.index'))
        ->post(route('supervisor.leave-requests.decide', $leave), [
            'decision' => 'rejected',
            'notes' => '',
        ])
        ->assertRedirect(route('supervisor.leave-requests.index'))
        ->assertSessionHasErrors(['notes']);

    expect($leave->fresh()->approval_status)->toBe(ApprovalStatus::Pending);
});

test('pengajar tidak bisa mengajukan izin pada jadwal yang sudah diabsen hadir', function () {
    $akademik = User::factory()->akademik()->create();
    $teacher = User::factory()->pengajar()->create();
    $schedule = KbmSchedule::factory()->create(['day_of_week' => 4]);

    TeacherAttendance::factory()->create([
        'teacher_id' => $teacher->id,
        'kbm_schedule_id' => $schedule->id,
        'attendance_date' => '2026-12-17',
        'status' => 'hadir',
        'approval_status' => 'approved',
    ]);

    $this->actingAs($akademik)
        ->post(route('akademik.leave-requests.store'), [
            'teacher_id' => $teacher->id,
            'kbm_schedule_id' => $schedule->id,
            'attendance_date' => '2026-12-17',
            'reason' => 'Tes',
        ])
        ->assertSessionHasErrors(['kbm_schedule_id']);
});
