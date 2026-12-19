<?php

namespace App\Models;

use App\Enums\WaEventType;
use App\Enums\WaNotificationStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * @property int $id
 * @property string $dedup_key
 * @property WaEventType $event_type
 * @property WaNotificationStatus $status
 * @property int|null $recipient_user_id
 * @property string|null $recipient_phone
 * @property string $message
 * @property string|null $provider_message_id
 * @property string|null $error_message
 * @property int $attempts
 */
#[Fillable([
    'dedup_key', 'event_type', 'notifiable_type', 'notifiable_id', 'recipient_user_id',
    'recipient_phone', 'message', 'status', 'provider_message_id', 'error_message',
    'attempts', 'queued_at', 'sent_at', 'failed_at',
])]
class WaNotificationLog extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'event_type' => WaEventType::class,
            'status' => WaNotificationStatus::class,
            'queued_at' => 'datetime',
            'sent_at' => 'datetime',
            'failed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function recipient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recipient_user_id');
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function notifiable(): MorphTo
    {
        return $this->morphTo();
    }
}
