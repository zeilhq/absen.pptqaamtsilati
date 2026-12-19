<?php

use App\Enums\TelegramDeliveryMode;
use App\Enums\TelegramEventType;
use App\Enums\TelegramLogStatus;
use App\Jobs\SendTelegramNotificationJob;
use App\Models\StudentAttendance;
use App\Models\TelegramNotificationLog;
use App\Models\TelegramSetting;
use App\Models\User;
use App\Services\Telegram\TelegramNotifier;
use Illuminate\Support\Facades\Queue;

test('notifikasi Telegram real-time segera memicu job', function () {
    Queue::fake();
    config(['services.telegram.enabled' => true, 'services.telegram.admin_chat_id' => '123']);
    TelegramSetting::current()->update(['enabled' => true, 'chat_id' => '123']);

    $notifier = app(TelegramNotifier::class);
    $notifier->scheduleChanged('sig', 'Jadwal berubah', User::factory()->admin()->create());

    $log = TelegramNotificationLog::first();
    expect($log->status)->toBe(TelegramLogStatus::Pending);
    expect($log->delivery_mode)->toBe(TelegramDeliveryMode::Realtime);
    Queue::assertPushed(SendTelegramNotificationJob::class);
});

test('notifikasi mode digest tidak memicu job tetapi tercatat sebagai pending', function () {
    Queue::fake();
    config(['services.telegram.enabled' => true]);
    $settings = TelegramSetting::current();
    $settings->update(['delivery_mode' => 'digest']);

    $notifier = app(TelegramNotifier::class);
    $notifier->studentAlfa(StudentAttendance::factory()->create());

    $log = TelegramNotificationLog::first();
    expect($log->status)->toBe(TelegramLogStatus::Pending);
    expect($log->delivery_mode)->toBe(TelegramDeliveryMode::Digest);
    Queue::assertNothingPushed();
});

test('command digest mengumpulkan beberapa pesan menjadi satu ringkasan', function () {
    Queue::fake();
    config(['services.telegram.enabled' => true]);
    $settings = TelegramSetting::current();
    $settings->update(['enabled' => true, 'delivery_mode' => 'digest', 'chat_id' => '123', 'digest_time' => '00:00']);

    // Buat 3 log pending digest
    TelegramNotificationLog::factory()->count(3)->create([
        'status' => TelegramLogStatus::Pending,
        'delivery_mode' => TelegramDeliveryMode::Digest,
    ]);

    $this->artisan('telegram:send-digest', ['--no-interaction' => true])->assertSuccessful();

    // Menciptakan 1 log ringkasan (DigestSummary)
    expect(TelegramNotificationLog::where('delivery_mode', TelegramDeliveryMode::DigestSummary)->count())->toBe(1);
    // 3 log awal berubah jadi batched
    expect(TelegramNotificationLog::where('status', TelegramLogStatus::Batched)->count())->toBe(3);
    Queue::assertPushed(SendTelegramNotificationJob::class, 1);
});

test('admin dapat mengubah pengaturan Telegram', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->put(route('admin.telegram.update'), [
            'enabled' => true,
            'delivery_mode' => 'digest',
            'digest_frequency' => 'daily',
            'digest_time' => '18:00',
            'chat_id' => '999,888',
            'events' => ['student_alfa' => false, 'leave_submitted' => true],
        ])
        ->assertRedirect();

    $settings = TelegramSetting::current();
    expect($settings->delivery_mode->value)->toBe('digest');
    expect($settings->chat_id)->toBe('999,888');
    expect($settings->wants(TelegramEventType::StudentAlfa))->toBeFalse();
});
