<?php

namespace App\Services\WhatsApp;

use Illuminate\Support\Facades\Http;

/**
 * Default driver: Meta WhatsApp Cloud API compatible JSON endpoint.
 * Swap this binding in AppServiceProvider for other gateways (Fonnte, Wablas, ...).
 */
final class HttpWhatsAppClient implements WhatsAppClient
{
    public function send(string $to, string $message): string
    {
        $base = rtrim((string) config('services.whatsapp.base_url'), '/');
        $sender = (string) config('services.whatsapp.sender');

        $response = Http::withToken((string) config('services.whatsapp.token'))
            ->acceptJson()
            ->asJson()
            ->connectTimeout(5)
            ->timeout((int) config('services.whatsapp.timeout', 10))
            ->post("{$base}/{$sender}/messages", [
                'messaging_product' => 'whatsapp',
                'recipient_type' => 'individual',
                'to' => $to,
                'type' => 'text',
                'text' => ['preview_url' => false, 'body' => $message],
            ])
            ->throw();

        return (string) ($response->json('messages.0.id') ?? '');
    }
}
