<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'username' => fake()->unique()->userName(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'role' => UserRole::Pengajar,
            'is_active' => true,
            'wa_number' => null,
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    public function admin(): static
    {
        return $this->state(fn (): array => ['role' => UserRole::Admin]);
    }

    public function supervisor(): static
    {
        return $this->state(fn (): array => ['role' => UserRole::Supervisor]);
    }

    public function akademik(): static
    {
        return $this->state(fn (): array => ['role' => UserRole::Akademik]);
    }

    public function pengajar(): static
    {
        return $this->state(fn (): array => ['role' => UserRole::Pengajar]);
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => ['is_active' => false]);
    }

    public function withWa(string $number = '081234567890'): static
    {
        return $this->state(fn (): array => ['wa_number' => $number]);
    }
}
