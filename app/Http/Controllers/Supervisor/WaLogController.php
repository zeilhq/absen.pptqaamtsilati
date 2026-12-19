<?php

namespace App\Http\Controllers\Supervisor;

use App\Enums\UserRole;
use App\Enums\WaEventType;
use App\Enums\WaNotificationStatus;
use App\Http\Controllers\Controller;
use App\Jobs\SendWaNotificationJob;
use App\Models\User;
use App\Models\WaNotificationLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class WaLogController extends Controller
{
    public function index(Request $request): Response
    {
        $statusFilter = $request->query('status');
        $eventFilter = $request->query('event');

        $logs = WaNotificationLog::query()
            ->with('recipient:id,name')
            ->when(
                in_array($statusFilter, ['pending', 'sent', 'failed'], true),
                fn ($query) => $query->where('status', $statusFilter),
            )
            ->when(
                WaEventType::tryFrom((string) $eventFilter),
                fn ($query, WaEventType $event) => $query->where('event_type', $event->value),
            )
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (WaNotificationLog $log): array => [
                'id' => $log->id,
                'event_type' => $log->event_type->value,
                'event_label' => $log->event_type->label(),
                'recipient' => $log->recipient?->name,
                'recipient_phone' => $log->recipient_phone,
                'message' => $log->message,
                'status' => $log->status->value,
                'status_label' => $log->status->label(),
                'attempts' => $log->attempts,
                'error_message' => $log->error_message,
                'created_at' => $log->created_at?->toIso8601String(),
                'sent_at' => $log->sent_at?->toIso8601String(),
            ]);

        return Inertia::render('supervisor/WaLogs', [
            'logs' => $logs,
            'statusFilter' => $statusFilter,
            'eventFilter' => $eventFilter,
            'eventOptions' => collect(WaEventType::cases())->map(fn (WaEventType $event): array => [
                'value' => $event->value,
                'label' => $event->label(),
            ])->all(),
            'waEnabled' => (bool) config('services.whatsapp.enabled'),
            'supervisorsWithWa' => User::query()
                ->where('role', UserRole::Supervisor)
                ->where('is_active', true)
                ->whereNotNull('wa_number')
                ->where('wa_number', '!=', '')
                ->count(),
        ]);
    }

    public function retry(WaNotificationLog $log): RedirectResponse
    {
        if ($log->status !== WaNotificationStatus::Failed) {
            return back()->with('error', 'Hanya notifikasi berstatus Gagal yang dapat dikirim ulang.');
        }

        $log->update([
            'status' => WaNotificationStatus::Pending,
            'error_message' => null,
            'failed_at' => null,
        ]);

        SendWaNotificationJob::dispatch($log->id);

        return back()->with('success', 'Notifikasi WhatsApp dijadwalkan ulang.');
    }
}
