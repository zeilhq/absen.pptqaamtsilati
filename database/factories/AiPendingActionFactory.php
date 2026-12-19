<?php

namespace Database\Factories;

use App\Enums\AiActionStatus;
use App\Models\AiConversation;
use App\Models\AiPendingAction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AiPendingAction>
 */
class AiPendingActionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'ai_conversation_id' => AiConversation::factory(),
            'user_id' => User::factory()->admin(),
            'tool_name' => 'schedule.save',
            'arguments' => ['day_of_week' => 1, 'start_time' => '08:00', 'end_time' => '09:00'],
            'summary' => 'Menambah jadwal',
            'status' => AiActionStatus::Pending,
            'expires_at' => now()->addMinutes(15),
        ];
    }
}
