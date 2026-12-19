<?php

namespace App\Http\Middleware;

use App\Models\AcademicGroup;
use App\Support\Period;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'username' => $user->username,
                    'email' => $user->email,
                    'role' => $user->role->value,
                    'role_label' => $user->role->label(),
                    'wa_number' => $user->wa_number,
                ] : null,
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
            'period' => fn () => Period::fromRequest($request)->toArray(),
            'academicGroups' => fn () => $user
                ? AcademicGroup::query()
                    ->orderBy('sort_order')
                    ->orderBy('name')
                    ->get(['id', 'name', 'code'])
                    ->map(fn (AcademicGroup $group): array => [
                        'id' => $group->id,
                        'name' => $group->name,
                        'code' => $group->code,
                    ])
                    ->all()
                : [],
            'features' => [
                'whatsapp' => (bool) config('services.whatsapp.enabled'),
                'telegram' => (bool) config('services.telegram.enabled'),
                'ai' => (bool) config('services.ai.enabled'),
            ],
        ];
    }
}
