<?php

namespace App\Services\Ai\Tools;

use App\Enums\ToolKind;
use App\Models\User;
use App\Services\Ai\AiDataAccess;
use App\Services\Ai\Contracts\ReadTool;

final class DataUsersReadTool implements ReadTool
{
    public function __construct(private AiDataAccess $access) {}

    public function name(): string
    {
        return 'data.users.read';
    }

    public function description(): string
    {
        return 'Membaca data seluruh user setelah akses password Admin aktif. Dapat mencari nama/username/email dan memfilter role.';
    }

    public function kind(): ToolKind
    {
        return ToolKind::Read;
    }

    public function parameters(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'query' => ['type' => 'string'],
                'role' => ['type' => 'string', 'enum' => ['admin', 'supervisor', 'akademik', 'pengajar']],
                'limit' => ['type' => 'integer'],
            ],
            'required' => [],
        ];
    }

    public function run(array $args): array
    {
        $this->access->ensureAuthorized();
        $limit = min(max((int) ($args['limit'] ?? 50), 1), 200);

        $users = User::query()
            ->when(isset($args['query']) && $args['query'] !== '', function ($query) use ($args): void {
                $query->where('name', 'like', '%'.$args['query'].'%')
                    ->orWhere('username', 'like', '%'.$args['query'].'%')
                    ->orWhere('email', 'like', '%'.$args['query'].'%');
            })
            ->when(isset($args['role']), fn ($query) => $query->where('role', $args['role']))
            ->orderBy('name')
            ->limit($limit)
            ->get(['id', 'name', 'username', 'email', 'role', 'is_active', 'wa_number', 'position', 'division'])
            ->map(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'username' => $user->username,
                'email' => $user->email,
                'role' => $user->role->value,
                'is_active' => $user->is_active,
                'wa_number' => $user->wa_number,
                'position' => $user->position,
                'division' => $user->division,
            ])
            ->all();

        return ['count' => count($users), 'users' => $users];
    }
}
