<?php

namespace Database\Factories;

use App\Enums\WaEventType;
use App\Enums\WaNotificationStatus;
use App\Models\WaNotificationLog;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<WaNotificationLog>
 */
class WaNotificationLogFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'dedup_key' => 'test:'.Str::random(10),
            'event_type' => WaEventType::StudentAlfa,
            'recipient_phone' => '6281234567890',
            'message' => 'Test WA',
            'status' => WaNotificationStatus::Pending,
            'queued_at' => now(),
        ];
    }
}
