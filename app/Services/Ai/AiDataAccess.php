<?php

namespace App\Services\Ai;

use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\Hash;

final class AiDataAccess
{
    public const SESSION_KEY = 'ai_data_authorized_until';

    public function authorize(User $admin, string $password): bool
    {
        if (! $admin->isAdmin() || ! Hash::check($password, $admin->password)) {
            return false;
        }

        request()->session()->put(self::SESSION_KEY, now()->addMinutes(15)->timestamp);

        return true;
    }

    public function ensureAuthorized(): void
    {
        $until = (int) request()->session()->get(self::SESSION_KEY, 0);
        if ($until < now()->timestamp) {
            throw new DomainException('Akses data AI belum aktif atau kedaluwarsa. Gunakan tombol Akses Data dan masukkan password Admin.');
        }
    }
}
