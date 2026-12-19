<?php

use App\Enums\WaNotificationStatus;
use App\Jobs\SendWaNotificationJob;
use App\Models\TeacherAttendance;
use App\Models\User;
use App\Models\WaNotificationLog;
use App\Services\WhatsApp\WhatsAppClient;
use App\Services\WhatsApp\WhatsAppNotifier;
use Illuminate\Support\Facades\Queue;

test('notifikasi WA dicatat sebagai pending dan memicu job', function () {
    Queue::fake();
    config(['services.whatsapp.enabled' => true]);
    $supervisor = User::factory()->supervisor()->state(['wa_number' => '081234567890'])->create();

    $notifier = app(WhatsAppNotifier::class);
    $notifier->teacherLeaveRequested(TeacherAttendance::factory()->create());

    $log = WaNotificationLog::first();
    expect($log->status)->toBe(WaNotificationStatus::Pending);
    expect($log->recipient_phone)->toBe('081234567890');
    Queue::assertPushed(SendWaNotificationJob::class);
});

test('deduplikasi mencegah pengiriman pesan identik ke supervisor yang sama', function () {
    Queue::fake();
    config(['services.whatsapp.enabled' => true]);
    $supervisor = User::factory()->supervisor()->withWa()->create();
    $attendance = TeacherAttendance::factory()->create();

    $notifier = app(WhatsAppNotifier::class);

    // Kirim dua kali
    $notifier->teacherLeaveRequested($attendance);
    $notifier->teacherLeaveRequested($attendance);

    expect(WaNotificationLog::count())->toBe(1);
    Queue::assertPushed(SendWaNotificationJob::class, 1);
});

test('job mengirim pesan melalui client dan memperbarui status log', function () {
    $log = WaNotificationLog::factory()->create([
        'status' => WaNotificationStatus::Pending,
        'recipient_phone' => '6281234567890',
        'message' => 'Halo',
    ]);

    $mockClient = Mockery::mock(WhatsAppClient::class);
    $mockClient->shouldReceive('send')
        ->once()
        ->with('6281234567890', 'Halo')
        ->andReturn('msg_id_123');

    $job = new SendWaNotificationJob($log->id);
    $job->handle($mockClient);

    $log->refresh();
    expect($log->status)->toBe(WaNotificationStatus::Sent);
    expect($log->provider_message_id)->toBe('msg_id_123');
    expect($log->sent_at)->not->toBeNull();
});

test('supervisor dapat mencoba mengirim ulang notifikasi yang gagal', function () {
    Queue::fake();
    $supervisor = User::factory()->supervisor()->create();
    $log = WaNotificationLog::factory()->create(['status' => WaNotificationStatus::Failed]);

    $this->actingAs($supervisor)
        ->post(route('supervisor.wa-logs.retry', $log))
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($log->fresh()->status)->toBe(WaNotificationStatus::Pending);
    Queue::assertPushed(SendWaNotificationJob::class);
});
