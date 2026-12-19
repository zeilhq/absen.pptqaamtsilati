<?php

namespace Database\Factories;

use App\Enums\TelegramDeliveryMode;
use App\Enums\TelegramEventType;
use App\Enums\TelegramLogStatus;
use App\Models\TelegramNotificationLog;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<TelegramNotificationLog>
 */
class TelegramNotificationLogFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'dedup_key' => 'test:'.Str::random(10),
            'event_type' => TelegramEventType::StudentAlfa,
            'delivery_mode' => TelegramDeliveryMode::Realtime,
            'chat_id' => '123456789',
            'message' => 'Test message',
            'status' => TelegramLogStatus::Pending,
            'queued_at' => now(),
        ];
    }
}
