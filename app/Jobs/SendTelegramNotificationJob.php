<?php

namespace App\Jobs;

use App\Enums\TelegramLogStatus;
use App\Models\TelegramNotificationLog;
use App\Services\Telegram\TelegramClient;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Str;
use Throwable;

class SendTelegramNotificationJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 15;

    public function __construct(public int $logId)
    {
        $this->tries = max(1, (int) config('services.telegram.tries', 3));
    }

    /**
     * @return array<int, int>
     */
    public function backoff(): array
    {
        return [30, 120, 300];
    }

    public function handle(TelegramClient $client): void
    {
        $log = TelegramNotificationLog::query()->find($this->logId);

        if (! $log || $log->status !== TelegramLogStatus::Pending) {
            return;
        }

        if (! $log->chat_id) {
            $log->update([
                'status' => TelegramLogStatus::Failed,
                'failed_at' => now(),
                'error_message' => 'Chat ID admin belum diatur',
            ]);

            return;
        }

        $log->increment('attempts');

        try {
            $providerId = $client->send($log->chat_id, $log->message);

            $log->update([
                'status' => TelegramLogStatus::Sent,
                'provider_message_id' => $providerId !== '' ? $providerId : null,
                'sent_at' => now(),
                'error_message' => null,
            ]);
        } catch (Throwable $e) {
            $log->update(['error_message' => Str::limit($e->getMessage(), 500)]);

            throw $e;
        }
    }

    public function failed(Throwable $e): void
    {
        TelegramNotificationLog::query()
            ->whereKey($this->logId)
            ->where('status', TelegramLogStatus::Pending->value)
            ->update([
                'status' => TelegramLogStatus::Failed->value,
                'failed_at' => now(),
                'error_message' => Str::limit($e->getMessage(), 500),
            ]);
    }
}
