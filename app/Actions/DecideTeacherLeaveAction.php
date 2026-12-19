<?php

namespace App\Actions;

use App\Enums\ApprovalStatus;
use App\Models\TeacherAttendance;
use App\Models\User;
use App\Services\Telegram\TelegramNotifier;
use DomainException;

final class DecideTeacherLeaveAction
{
    public function __construct(private TelegramNotifier $telegram) {}

    public function handle(TeacherAttendance $attendance, string $decision, ?string $notes, User $approver): TeacherAttendance
    {
        if (! in_array($decision, [ApprovalStatus::Approved->value, ApprovalStatus::Rejected->value], true)) {
            throw new DomainException('Keputusan tidak dikenal.');
        }

        if ($attendance->approval_status !== ApprovalStatus::Pending) {
            throw new DomainException('Pengajuan izin ini sudah diproses.');
        }

        $notes = $notes !== null ? trim($notes) : null;

        if ($decision === ApprovalStatus::Rejected->value && ($notes === null || $notes === '')) {
            throw new DomainException('Catatan wajib diisi saat menolak pengajuan izin.');
        }

        $attendance->update([
            'approval_status' => $decision,
            'approval_notes' => $notes !== '' ? $notes : null,
            'approved_by' => $approver->id,
        ]);

        $this->telegram->teacherLeaveDecided($attendance->fresh(['teacher', 'schedule', 'approver']));

        return $attendance;
    }
}
