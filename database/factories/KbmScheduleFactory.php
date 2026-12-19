<?php

namespace Database\Factories;

use App\Models\KbmSchedule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KbmSchedule>
 */
class KbmScheduleFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'teacher_id' => null,
            'teaching_group_id' => null,
            'day_of_week' => fake()->numberBetween(1, 6),
            'start_time' => '08:00:00',
            'end_time' => '09:30:00',
            'is_custom' => false,
        ];
    }

    public function custom(int $teacherId): static
    {
        return $this->state(fn (): array => [
            'teacher_id' => $teacherId,
            'is_custom' => true,
        ]);
    }
}
