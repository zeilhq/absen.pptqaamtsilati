<?php

namespace App\Http\Controllers\Admin;

use App\Enums\TelegramDeliveryMode;
use App\Enums\TelegramEventType;
use App\Enums\TelegramLogStatus;
use App\Http\Controllers\Controller;
use App\Jobs\SendTelegramNotificationJob;
use App\Models\TelegramNotificationLog;
use App\Models\TelegramSetting;
use App\Services\Telegram\TelegramClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class TelegramController extends Controller
{
    public function index(Request $request): Response
    {
        $settings = TelegramSetting::current();
        $statusFilter = $request->query('status');

        $logs = TelegramNotificationLog::query()
            ->when(
                in_array($statusFilter, ['pending', 'sent', 'failed', 'batched'], true),
                fn ($query) => $query->where('status', $statusFilter),
            )
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (TelegramNotificationLog $log): array => [
                'id' => $log->id,
                'event_type' => $log->event_type->value,
                'event_label' => $log->event_type->label(),
                'delivery_mode' => $log->delivery_mode->value,
                'delivery_label' => $log->delivery_mode->label(),
                'chat_id' => $log->chat_id,
                'message' => $log->message,
                'status' => $log->status->value,
                'status_label' => $log->status->label(),
                'attempts' => $log->attempts,
                'error_message' => $log->error_message,
                'created_at' => $log->created_at?->toIso8601String(),
                'sent_at' => $log->sent_at?->toIso8601String(),
                'digest_log_id' => $log->digest_log_id,
            ]);

        return Inertia::render('admin/Telegram', [
            'settings' => [
                'enabled' => $settings->enabled,
                'delivery_mode' => $settings->delivery_mode->value,
                'digest_frequency' => $settings->digest_frequency,
                'digest_time' => $settings->digest_time,
                'chat_id' => $settings->chat_id,
                'events' => collect(TelegramEventType::toggleable())->mapWithKeys(
                    fn (TelegramEventType $event): array => [$event->value => $settings->wants($event)]
                )->all(),
                'updated_at' => $settings->updated_at?->toIso8601String(),
            ],
            'eventOptions' => collect(TelegramEventType::toggleable())->map(fn (TelegramEventType $event): array => [
                'value' => $event->value,
                'label' => $event->label(),
            ])->all(),
            'deliveryModes' => collect([TelegramDeliveryMode::Realtime, TelegramDeliveryMode::Digest])->map(fn (TelegramDeliveryMode $mode): array => [
                'value' => $mode->value,
                'label' => $mode->label(),
            ])->all(),
            'logs' => $logs,
            'statusFilter' => $statusFilter,
            'botConfigured' => filled(config('services.telegram.bot_token')),
            'envChatId' => (string) config('services.telegram.admin_chat_id'),
            'enabledByEnv' => (bool) config('services.telegram.enabled'),
            'whatsapp' => [
                'enabled' => (bool) config('services.whatsapp.enabled'),
                'base_url' => (string) config('services.whatsapp.base_url'),
                'token_configured' => filled(config('services.whatsapp.token')),
                'sender' => (string) config('services.whatsapp.sender'),
                'timeout' => (int) config('services.whatsapp.timeout'),
                'tries' => (int) config('services.whatsapp.tries'),
                'unrecorded_enabled' => (bool) config('services.whatsapp.unrecorded.enabled'),
                'unrecorded_grace' => (int) config('services.whatsapp.unrecorded.grace_minutes'),
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $eventKeys = array_map(fn (TelegramEventType $event): string => $event->value, TelegramEventType::toggleable());

        $data = $request->validate([
            'enabled' => ['required', 'boolean'],
            'delivery_mode' => ['required', Rule::in(['realtime', 'digest'])],
            'digest_frequency' => ['required', Rule::in(['hourly', 'daily'])],
            'digest_time' => ['required', 'date_format:H:i'],
            'chat_id' => ['nullable', 'string', 'max:255'],
            'events' => ['present', 'array'],
            'events.*' => ['boolean'],
        ]);

        $events = [];
        foreach ($eventKeys as $key) {
            $events[$key] = (bool) ($data['events'][$key] ?? false);
        }

        $settings = TelegramSetting::current();
        $settings->update([
            'enabled' => $data['enabled'],
            'delivery_mode' => $data['delivery_mode'],
            'digest_frequency' => $data['digest_frequency'],
            'digest_time' => $data['digest_time'],
            'chat_id' => filled($data['chat_id'] ?? null) ? trim((string) $data['chat_id']) : null,
            'events' => $events,
            'updated_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Pengaturan notifikasi Telegram berhasil disimpan.');
    }

    public function test(Request $request, TelegramClient $client): RedirectResponse
    {
        $settings = TelegramSetting::current();
        $chatIds = $settings->chatIds();

        if (! filled(config('services.telegram.bot_token'))) {
            return back()->with('error', 'TELEGRAM_BOT_TOKEN belum diatur di .env.');
        }

        if ($chatIds === []) {
            return back()->with('error', 'Chat ID admin belum diatur (env TELEGRAM_ADMIN_CHAT_ID atau kolom Chat ID).');
        }

        $ok = 0;
        $failed = 0;
        $message = '<b>Pesan Uji — Absensi PPTQA</b>'."\n".'Koneksi bot Telegram untuk notifikasi Admin berhasil. '.now()->locale('id')->translatedFormat('j F Y H:i').' WIB.';

        foreach ($chatIds as $chatId) {
            $log = TelegramNotificationLog::query()->create([
                'dedup_key' => 'test:'.now()->format('YmdHis').':'.$chatId.':'.substr(md5((string) microtime(true)), 0, 6),
                'event_type' => TelegramEventType::Test,
                'delivery_mode' => TelegramDeliveryMode::Realtime,
                'chat_id' => $chatId,
                'message' => $message,
                'payload' => ['test' => true],
                'status' => TelegramLogStatus::Pending,
                'queued_at' => now(),
            ]);

            try {
                $providerId = $client->send($chatId, $message);
                $log->update([
                    'status' => TelegramLogStatus::Sent,
                    'provider_message_id' => $providerId !== '' ? $providerId : null,
                    'sent_at' => now(),
                    'attempts' => 1,
                ]);
                $ok++;
            } catch (Throwable $e) {
                $log->update([
                    'status' => TelegramLogStatus::Failed,
                    'failed_at' => now(),
                    'attempts' => 1,
                    'error_message' => mb_substr($e->getMessage(), 0, 500),
                ]);
                $failed++;
            }
        }

        return $failed === 0
            ? back()->with('success', "Pesan uji Telegram terkirim ke {$ok} chat.")
            : back()->with('error', "Pesan uji gagal dikirim ke {$failed} chat. Periksa token/chat ID.");
    }

    public function retry(TelegramNotificationLog $log): RedirectResponse
    {
        if ($log->status !== TelegramLogStatus::Failed) {
            return back()->with('error', 'Hanya notifikasi berstatus Gagal yang dapat dikirim ulang.');
        }

        $log->update([
            'status' => TelegramLogStatus::Pending,
            'error_message' => null,
            'failed_at' => null,
        ]);

        try {
            SendTelegramNotificationJob::dispatchSync($log->id);

            return back()->with('success', 'Notifikasi Telegram berhasil dikirim ulang.');
        } catch (Throwable $e) {
            $log->update([
                'status' => TelegramLogStatus::Failed,
                'failed_at' => now(),
                'error_message' => mb_substr($e->getMessage(), 0, 500),
            ]);

            return back()->with('error', 'Gagal mengirim ulang notifikasi Telegram: '.mb_substr($e->getMessage(), 0, 160));
        }
    }

    private function waGatewayUrl(): string
    {
        return rtrim((string) env('WA_GATEWAY_URL', 'http://127.0.0.1:3001'), '/');
    }

    public function waStatus(): JsonResponse
    {
        try {
            $res = Http::timeout(5)->get($this->waGatewayUrl().'/status');

            return response()->json($res->json() ?? ['connected' => false, 'status' => 'offline'], $res->status());
        } catch (Throwable) {
            return response()->json([
                'connected' => false,
                'status' => 'offline',
                'user' => null,
                'hasQr' => false,
            ]);
        }
    }

    public function waQr(): JsonResponse
    {
        try {
            $res = Http::timeout(5)->get($this->waGatewayUrl().'/qr');

            return response()->json($res->json() ?? ['connected' => false, 'status' => 'offline', 'qr' => null], $res->status());
        } catch (Throwable) {
            return response()->json([
                'connected' => false,
                'status' => 'offline',
                'qr' => null,
                'user' => null,
            ]);
        }
    }

    public function waSend(Request $request): JsonResponse
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'max:30'],
            'message' => ['required', 'string', 'max:2000'],
        ]);

        try {
            $res = Http::timeout(15)->post($this->waGatewayUrl().'/send', $data);

            return response()->json($res->json() ?? ['ok' => false, 'error' => 'Respons tidak valid.'], $res->status());
        } catch (Throwable $e) {
            return response()->json([
                'ok' => false,
                'error' => 'Gateway WA belum aktif di '.$this->waGatewayUrl().'.',
            ], 503);
        }
    }

    public function waLogout(): JsonResponse
    {
        try {
            $res = Http::timeout(10)->post($this->waGatewayUrl().'/logout');

            return response()->json($res->json() ?? ['ok' => false], $res->status());
        } catch (Throwable) {
            return response()->json(['ok' => false, 'error' => 'Gateway WA tidak dapat dihubungi.'], 503);
        }
    }
}
