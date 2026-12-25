<?php

namespace App\Services\Ai\Tools;

use App\Enums\ToolKind;
use App\Models\User;
use App\Services\Ai\ActionProposal;
use App\Services\Ai\ActionResult;
use App\Services\Ai\Contracts\WriteTool;
use DomainException;
use Illuminate\Support\Facades\Hash;

final class DataUserWriteTool implements WriteTool
{
    public function name(): string
    {
        return 'data.user.write';
    }

    public function description(): string
    {
        return 'Membuat atau mengubah data seluruh user. Perubahan memerlukan konfirmasi dan password Admin.';
    }

    public function kind(): ToolKind
    {
        return ToolKind::Write;
    }

    public function parameters(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'operation' => ['type' => 'string', 'enum' => ['create', 'update']],
                'user_id' => ['type' => 'integer'],
                'name' => ['type' => 'string'],
                'username' => ['type' => 'string'],
                'email' => ['type' => 'string'],
                'role' => ['type' => 'string', 'enum' => ['admin', 'supervisor', 'akademik', 'pengajar']],
                'password' => ['type' => 'string'],
                'is_active' => ['type' => 'boolean'],
                'wa_number' => ['type' => 'string'],
                'position' => ['type' => 'string'],
                'division' => ['type' => 'string'],
            ],
            'required' => ['operation'],
        ];
    }

    public function propose(array $args): ActionProposal
    {
        if ($args['operation'] === 'create') {
            if (empty($args['name']) || empty($args['email']) || empty($args['role']) || empty($args['password'])) {
                throw new DomainException('Pembuatan user memerlukan name, email, role, dan password.');
            }
            $args['password'] = Hash::make((string) $args['password']);

            return new ActionProposal("Tambah user {$args['name']} ({$args['role']}).", $args, ['after' => ['name' => $args['name'], 'email' => $args['email'], 'role' => $args['role']]]);
        }

        if (empty($args['user_id'])) {
            throw new DomainException('Perubahan user memerlukan user_id.');
        }
        if (! empty($args['password'])) {
            $args['password'] = Hash::make((string) $args['password']);
        }
        $user = User::query()->find((int) $args['user_id']);
        if (! $user) {
            throw new DomainException('User tidak ditemukan.');
        }

        return new ActionProposal("Ubah data user {$user->name}.", $args, [
            'before' => ['name' => $user->name, 'email' => $user->email, 'role' => $user->role->value],
            'after' => array_filter(['name' => $args['name'] ?? null, 'email' => $args['email'] ?? null, 'role' => $args['role'] ?? null], fn ($value): bool => $value !== null),
        ]);
    }

    public function execute(array $args, User $admin): ActionResult
    {
        $fields = collect($args)->except(['operation', 'user_id'])->filter(fn ($value): bool => $value !== null && $value !== '')->all();
        if ($args['operation'] === 'create') {
            $user = User::query()->create(array_merge(['is_active' => true], $fields));

            return new ActionResult("User {$user->name} berhasil ditambahkan.", null, ['id' => $user->id, 'name' => $user->name]);
        }

        $user = User::query()->findOrFail((int) $args['user_id']);
        $before = ['id' => $user->id, 'name' => $user->name, 'email' => $user->email];
        $user->update($fields);

        return new ActionResult("User {$user->name} berhasil diubah.", $before, ['id' => $user->id, 'name' => $user->name, 'email' => $user->email]);
    }
}
