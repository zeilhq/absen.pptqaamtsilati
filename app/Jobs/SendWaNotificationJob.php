<?php

namespace App\Jobs;

use App\Enums\WaNotificationStatus;
use App\Models\WaNotificationLog;
use App\Services\WhatsApp\WhatsAppClient;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Str;
use Throwable;

class SendWaNotificationJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 15;

    public function __construct(public int $logId)
    {
        $this->tries = max(1, (int) config('services.whatsapp.tries', 3));
    }

    /**
     * @return array<int, int>
     */
    public function backoff(): array
    {
        return [30, 120, 300];
    }

    public function handle(WhatsAppClient $client): void
    {
        $log = WaNotificationLog::query()->find($this->logId);

        if (! $log || $log->status !== WaNotificationStatus::Pending) {
            return;
        }

        $log->increment('attempts');

        try {
            $providerId = $client->send((string) $log->recipient_phone, $log->message);

            $log->update([
                'status' => WaNotificationStatus::Sent,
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
        WaNotificationLog::query()
            ->whereKey($this->logId)
            ->where('status', WaNotificationStatus::Pending->value)
            ->update([
                'status' => WaNotificationStatus::Failed->value,
                'failed_at' => now(),
                'error_message' => Str::limit($e->getMessage(), 500),
            ]);
    }
}
