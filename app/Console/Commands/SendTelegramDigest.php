<?php

namespace App\Console\Commands;

use App\Enums\TelegramDeliveryMode;
use App\Enums\TelegramEventType;
use App\Enums\TelegramLogStatus;
use App\Jobs\SendTelegramNotificationJob;
use App\Models\TelegramNotificationLog;
use App\Models\TelegramSetting;
use Illuminate\Console\Command;

class SendTelegramDigest extends Command
{
    protected $signature = 'telegram:send-digest';

    protected $description = 'Kirim ringkasan berkala notifikasi Telegram Admin (mode digest)';

    public function handle(): int
    {
        if (! config('services.telegram.enabled')) {
            return self::SUCCESS;
        }

        $settings = TelegramSetting::current();

        if (! $settings->enabled || ! $settings->usesDigest()) {
            return self::SUCCESS;
        }

        $now = now();
        $frequency = $settings->digest_frequency === 'hourly' ? 'hourly' : 'daily';

        if ($frequency === 'daily' && $now->format('H:i') < $settings->digest_time) {
            return self::SUCCESS;
        }

        $pending = TelegramNotificationLog::query()
            ->where('status', TelegramLogStatus::Pending->value)
            ->where('delivery_mode', TelegramDeliveryMode::Digest->value)
            ->orderBy('id')
            ->get();

        if ($pending->isEmpty()) {
            return self::SUCCESS;
        }

        $chatIds = $settings->chatIds();

        if ($chatIds === []) {
            TelegramNotificationLog::query()
                ->whereIn('id', $pending->pluck('id'))
                ->update(['status' => TelegramLogStatus::Failed->value, 'failed_at' => $now, 'error_message' => 'Chat ID admin belum diatur']);

            return self::SUCCESS;
        }

        $slot = $frequency === 'hourly' ? $now->format('Y-m-d-H') : $now->format('Y-m-d');
        $header = $frequency === 'hourly'
            ? 'Ringkasan Notifikasi Admin — '.$now->locale('id')->translatedFormat('j F Y, H:00').' WIB'
            : 'Ringkasan Harian Notifikasi Admin — '.$now->locale('id')->translatedFormat('l, j F Y');

        $chunks = [];
        $currentLines = [];
        $currentRows = [];
        $length = 0;

        foreach ($pending as $log) {
            $line = '<b>'.e($log->event_type->label()).'</b>'."\n".($log->payload['digest_line'] ?? strip_tags($log->message));
            $lineLength = mb_strlen($line) + 2;

            if ($currentLines !== [] && $length + $lineLength > 3300) {
                $chunks[] = ['lines' => $currentLines, 'rows' => $currentRows];
                $currentLines = [];
                $currentRows = [];
                $length = 0;
            }

            $currentLines[] = $line;
            $currentRows[] = $log->id;
            $length += $lineLength;
        }

        if ($currentLines !== []) {
            $chunks[] = ['lines' => $currentLines, 'rows' => $currentRows];
        }

        $total = count($chunks);

        foreach ($chatIds as $chatIndex => $chatId) {
            foreach ($chunks as $index => $chunk) {
                $text = '<b>'.e($header).($total > 1 ? ' ('.($index + 1).'/'.$total.')' : '').'</b>'."\n\n".implode("\n\n", $chunk['lines']);

                $summary = TelegramNotificationLog::query()->firstOrCreate(
                    ['dedup_key' => "digest:{$frequency}:{$slot}:{$chatId}:".($index + 1)],
                    [
                        'event_type' => TelegramEventType::Digest->value,
                        'delivery_mode' => TelegramDeliveryMode::DigestSummary->value,
                        'chat_id' => $chatId,
                        'message' => $text,
                        'status' => TelegramLogStatus::Pending->value,
                        'queued_at' => $now,
                    ],
                );

                if ($summary->wasRecentlyCreated) {
                    try {
                        SendTelegramNotificationJob::dispatchSync($summary->id);
                    } catch (\Throwable $e) {
                        $summary->update([
                            'status' => TelegramLogStatus::Failed,
                            'failed_at' => now(),
                            'error_message' => mb_substr($e->getMessage(), 0, 500),
                        ]);
                        report($e);
                    }
                }

                if ($chatIndex === 0) {
                    TelegramNotificationLog::query()
                        ->whereIn('id', $chunk['rows'])
                        ->where('status', TelegramLogStatus::Pending->value)
                        ->update(['status' => TelegramLogStatus::Batched->value, 'digest_log_id' => $summary->id]);
                }
            }
        }

        $this->info("Ringkasan Telegram diproses: {$pending->count()} notifikasi dalam {$total} pesan.");

        return self::SUCCESS;
    }
}
