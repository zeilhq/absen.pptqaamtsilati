<?php

namespace App\Models;

use App\Enums\AiActionStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $ai_conversation_id
 * @property int $user_id
 * @property string $tool_name
 * @property array<string, mixed> $arguments
 * @property string $summary
 * @property array{before?: array<string, mixed>, after?: array<string, mixed>}|null $preview
 * @property string|null $source_prompt
 * @property AiActionStatus $status
 * @property Carbon $expires_at
 * @property Carbon|null $resolved_at
 * @property string|null $result_message
 */
#[Fillable([
    'ai_conversation_id', 'user_id', 'tool_name', 'arguments', 'summary', 'preview', 'source_prompt',
    'status', 'expires_at', 'resolved_at', 'result_message',
])]
class AiPendingAction extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'arguments' => 'array',
            'preview' => 'array',
            'status' => AiActionStatus::class,
            'expires_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<AiConversation, $this>
     */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(AiConversation::class, 'ai_conversation_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
