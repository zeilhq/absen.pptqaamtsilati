<?php

namespace App\Services\Telegram;

use Illuminate\Support\Facades\Http;

final class HttpTelegramClient implements TelegramClient
{
    public function send(string $chatId, string $html): string
    {
        $base = rtrim((string) config('services.telegram.base_url', 'https://api.telegram.org'), '/');
        $token = (string) config('services.telegram.bot_token');

        $response = Http::acceptJson()
            ->asJson()
            ->connectTimeout(5)
            ->timeout((int) config('services.telegram.timeout', 10))
            ->post("{$base}/bot{$token}/sendMessage", [
                'chat_id' => $chatId,
                'text' => $html,
                'parse_mode' => 'HTML',
                'disable_web_page_preview' => true,
            ])
            ->throw();

        return (string) ($response->json('result.message_id') ?? '');
    }
}
