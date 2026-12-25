<?php

namespace App\Services\Ai\Tools;

use App\Enums\ToolKind;
use App\Models\User;
use App\Services\Ai\ActionProposal;
use App\Services\Ai\ActionResult;
use App\Services\Ai\Contracts\WriteTool;
use DomainException;

final class DataUserDeleteTool implements WriteTool
{
    public function name(): string
    {
        return 'data.user.delete';
    }

    public function description(): string
    {
        return 'Menonaktifkan/mengarsipkan user (bukan hapus permanen). Membutuhkan konfirmasi dan password Admin.';
    }

    public function kind(): ToolKind
    {
        return ToolKind::Write;
    }

    public function parameters(): array
    {
        return [
            'type' => 'object',
            'properties' => ['user_id' => ['type' => 'integer']],
            'required' => ['user_id'],
        ];
    }

    public function propose(array $args): ActionProposal
    {
        $user = User::query()->find((int) $args['user_id']);
        if (! $user) {
            throw new DomainException('User tidak ditemukan.');
        }
        if ($user->isAdmin()) {
            throw new DomainException('User Admin tidak boleh dinonaktifkan melalui tool ini.');
        }

        return new ActionProposal("Nonaktifkan/arsipkan user {$user->name}.", ['user_id' => $user->id], ['before' => ['is_active' => $user->is_active], 'after' => ['is_active' => false]]);
    }

    public function execute(array $args, User $admin): ActionResult
    {
        $user = User::query()->findOrFail((int) $args['user_id']);
        if ($user->id === $admin->id || $user->isAdmin()) {
            throw new DomainException('Admin aktif atau akun Admin tidak boleh dinonaktifkan.');
        }
        $before = ['id' => $user->id, 'is_active' => $user->is_active];
        $user->update(['is_active' => false]);

        return new ActionResult("User {$user->name} dinonaktifkan/diarsipkan.", $before, ['id' => $user->id, 'is_active' => false]);
    }
}
