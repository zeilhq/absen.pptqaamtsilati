<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $user_id
 * @property int|null $ai_pending_action_id
 * @property string $tool_name
 * @property array<string, mixed> $arguments
 * @property array<string, mixed>|null $before
 * @property array<string, mixed>|null $after
 * @property string $status
 * @property string|null $message
 * @property string|null $source_prompt
 * @property string|null $ip_address
 */
#[Fillable([
    'user_id', 'ai_pending_action_id', 'tool_name', 'arguments', 'before',
    'after', 'status', 'message', 'source_prompt', 'ip_address',
])]
class AiActionLog extends Model
{
    protected function casts(): array
    {
        return [
            'arguments' => 'array',
            'before' => 'array',
            'after' => 'array',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
