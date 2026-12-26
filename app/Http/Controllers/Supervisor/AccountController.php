<?php

namespace App\Http\Controllers\Supervisor;

use App\Enums\UserRole;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\Controller;
use App\Support\WaNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AccountController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $baseUrl = match ($user->role) {
            UserRole::Admin => '/admin/account',
            UserRole::Akademik => '/akademik/account',
            UserRole::Pengajar => '/pengajar/account',
            default => '/supervisor/account',
        };

        return Inertia::render('supervisor/Account', [
            'baseUrl' => $baseUrl,
            'roleLabel' => $user->role->label(),
            'profile' => [
                'name' => $user->name,
                'username' => $user->username,
                'email' => $user->email,
                'wa_number' => $user->wa_number,
                'address' => $user->address,
            ],
            'google' => [
                'configured' => GoogleAuthController::isConfigured(),
                'connected' => filled($user->google_id),
                'email' => $user->google_email,
                'avatar' => $user->google_avatar,
                'connected_at' => $user->google_connected_at?->toIso8601String(),
            ],
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'username' => ['required', 'string', 'max:80', Rule::unique('users', 'username')->ignore($user->id)],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'wa_number' => ['nullable', 'string', 'max:30', function (string $attribute, mixed $value, \Closure $fail): void {
                if ($value !== null && $value !== '' && ! WaNumber::isValid(WaNumber::normalize((string) $value))) {
                    $fail('Nomor WhatsApp tidak valid. Contoh: 081234567890.');
                }
            }],
            'address' => ['nullable', 'string', 'max:500'],
        ]);

        $data['wa_number'] = WaNumber::normalize($data['wa_number'] ?? null);
        $user->update($data);

        return back()->with('success', 'Profil akun berhasil diperbarui.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $request->user()->update([
            'password' => Hash::make($data['password']),
        ]);

        return back()->with('success', 'Password berhasil diperbarui.');
    }
}
