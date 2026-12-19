<?php

namespace App\Models;

use App\Enums\TelegramDeliveryMode;
use App\Enums\TelegramEventType;
use App\Enums\TelegramLogStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * @property int $id
 * @property string $dedup_key
 * @property TelegramEventType $event_type
 * @property TelegramDeliveryMode $delivery_mode
 * @property string|null $chat_id
 * @property string $message
 * @property array<string, mixed>|null $payload
 * @property TelegramLogStatus $status
 * @property int|null $digest_log_id
 * @property string|null $provider_message_id
 * @property string|null $error_message
 * @property int $attempts
 */
#[Fillable([
    'dedup_key', 'event_type', 'delivery_mode', 'chat_id', 'message', 'payload', 'status',
    'digest_log_id', 'provider_message_id', 'error_message', 'attempts',
    'queued_at', 'sent_at', 'failed_at',
])]
class TelegramNotificationLog extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'event_type' => TelegramEventType::class,
            'delivery_mode' => TelegramDeliveryMode::class,
            'status' => TelegramLogStatus::class,
            'payload' => 'array',
            'queued_at' => 'datetime',
            'sent_at' => 'datetime',
            'failed_at' => 'datetime',
        ];
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function notifiable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return BelongsTo<TelegramNotificationLog, $this>
     */
    public function digestLog(): BelongsTo
    {
        return $this->belongsTo(self::class, 'digest_log_id');
    }
}
