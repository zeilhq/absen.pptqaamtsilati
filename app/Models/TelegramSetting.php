<?php

namespace App\Models;

use App\Enums\TelegramDeliveryMode;
use App\Enums\TelegramEventType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

/**
 * @property int $id
 * @property bool $enabled
 * @property TelegramDeliveryMode $delivery_mode
 * @property string $digest_frequency
 * @property string $digest_time
 * @property array<string, bool>|null $events
 * @property string|null $chat_id
 * @property int|null $updated_by
 */
#[Fillable(['enabled', 'delivery_mode', 'digest_frequency', 'digest_time', 'events', 'chat_id', 'updated_by'])]
class TelegramSetting extends Model
{
    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'delivery_mode' => TelegramDeliveryMode::class,
            'events' => 'array',
        ];
    }

    /**
     * @return array<string, bool>
     */
    public static function defaultEvents(): array
    {
        return collect(TelegramEventType::toggleable())
            ->mapWithKeys(fn (TelegramEventType $event): array => [$event->value => true])
            ->all();
    }

    public static function current(): self
    {
        return static::query()->firstOrCreate(
            ['id' => 1],
            [
                'enabled' => true,
                'delivery_mode' => TelegramDeliveryMode::Realtime,
                'digest_frequency' => 'daily',
                'digest_time' => '17:00',
                'events' => static::defaultEvents(),
            ],
        );
    }

    public function wants(TelegramEventType $event): bool
    {
        return (bool) Arr::get($this->events ?? [], $event->value, true);
    }

    /**
     * @return array<int, string>
     */
    public function chatIds(): array
    {
        $raw = $this->chat_id ?: (string) config('services.telegram.admin_chat_id');

        return array_values(array_filter(array_map('trim', explode(',', $raw))));
    }

    public function usesDigest(): bool
    {
        return $this->delivery_mode === TelegramDeliveryMode::Digest;
    }
}
