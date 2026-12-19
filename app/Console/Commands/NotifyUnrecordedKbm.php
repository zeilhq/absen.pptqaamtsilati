<?php

namespace App\Console\Commands;

use App\Services\Telegram\TelegramNotifier;
use App\Services\UnrecordedSessions;
use App\Services\WhatsApp\WhatsAppNotifier;
use Illuminate\Console\Command;

class NotifyUnrecordedKbm extends Command
{
    protected $signature = 'kbm:notify-unrecorded';

    protected $description = 'Kirim notifikasi WA & Telegram untuk sesi KBM yang melewati batas waktu namun belum diabsen';

    public function handle(UnrecordedSessions $unrecorded, WhatsAppNotifier $wa, TelegramNotifier $telegram): int
    {
        $waActive = (bool) config('services.whatsapp.enabled') && (bool) config('services.whatsapp.unrecorded.enabled');
        $telegramActive = (bool) config('services.telegram.enabled');

        if (! $waActive && ! $telegramActive) {
            return self::SUCCESS;
        }

        $date = now();
        $sessions = $unrecorded->forDate($date, onlyPastGrace: true);

        foreach ($sessions as $session) {
            if ($waActive) {
                $wa->kbmNotRecorded($session['schedule'], $session['group'], $session['teacher'], $date);
            }

            if ($telegramActive) {
                $telegram->kbmNotRecorded($session['schedule'], $session['group'], $session['teacher'], $date);
            }
        }

        $this->info("Sesi belum diabsen diproses: {$sessions->count()}");

        return self::SUCCESS;
    }
}
