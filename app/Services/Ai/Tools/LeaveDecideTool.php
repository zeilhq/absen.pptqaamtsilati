<?php

namespace App\Services\Ai\Tools;

use App\Actions\DecideTeacherLeaveAction;
use App\Enums\ApprovalStatus;
use App\Enums\ToolKind;
use App\Models\TeacherAttendance;
use App\Models\User;
use App\Services\Ai\ActionProposal;
use App\Services\Ai\ActionResult;
use App\Services\Ai\Contracts\WriteTool;
use App\Support\Fmt;
use DomainException;

final class LeaveDecideTool implements WriteTool
{
    public function __construct(private DecideTeacherLeaveAction $action) {}

    public function name(): string
    {
        return 'leave.decide';
    }

    public function description(): string
    {
        return 'Usulkan ACC (approved) atau tolak (rejected) pengajuan izin pengajar yang masih menunggu. Catatan wajib saat menolak. Hanya usulan; eksekusi setelah konfirmasi Admin.';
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
                'teacher_attendance_id' => ['type' => 'integer'],
                'decision' => ['type' => 'string', 'enum' => ['approved', 'rejected']],
                'notes' => ['type' => 'string', 'description' => 'Catatan keputusan; wajib bila rejected.'],
            ],
            'required' => ['teacher_attendance_id', 'decision'],
        ];
    }

    public function propose(array $args): ActionProposal
    {
        $attendance = TeacherAttendance::query()->with(['teacher', 'schedule'])->find((int) ($args['teacher_attendance_id'] ?? 0));

        if (! $attendance) {
            throw new DomainException("Pengajuan izin dengan ID {$args['teacher_attendance_id']} tidak ditemukan.");
        }

        if ($attendance->approval_status !== ApprovalStatus::Pending) {
            throw new DomainException('Pengajuan izin ini sudah diproses (status: '.$attendance->approval_status->label().').');
        }

        $decision = (string) ($args['decision'] ?? '');
        $notes = isset($args['notes']) ? trim((string) $args['notes']) : null;

        if ($decision === ApprovalStatus::Rejected->value && ($notes === null || $notes === '')) {
            throw new DomainException('Catatan wajib diisi saat menolak pengajuan izin.');
        }

        $label = $decision === ApprovalStatus::Approved->value ? 'ACC (setujui)' : 'Tolak';
        $summary = "{$label} izin {$attendance->teacher?->name}: ".Fmt::schedule($attendance->attendance_date, $attendance->schedule)
            .' · Alasan: '.($attendance->reason ?: '-')
            .($notes ? ' · Catatan: '.$notes : '');

        $preview = [
            'before' => [
                'Status' => $attendance->approval_status->label(),
                'Catatan' => $attendance->approval_notes ?: '-',
            ],
            'after' => [
                'Status' => $decision === ApprovalStatus::Approved->value ? 'Disetujui (ACC)' : 'Ditolak',
                'Catatan' => $notes ?: '-',
            ],
        ];

        return new ActionProposal($summary, [
            'teacher_attendance_id' => $attendance->id,
            'decision' => $decision,
            'notes' => $notes,
        ], $preview);
    }

    public function execute(array $args, User $admin): ActionResult
    {
        $attendance = TeacherAttendance::query()->find((int) ($args['teacher_attendance_id'] ?? 0));

        if (! $attendance) {
            throw new DomainException('Pengajuan izin tidak ditemukan.');
        }

        $before = [
            'approval_status' => $attendance->approval_status->value,
            'approval_notes' => $attendance->approval_notes,
            'approved_by' => $attendance->approved_by,
        ];

        $updated = $this->action->handle(
            $attendance,
            (string) $args['decision'],
            isset($args['notes']) ? (string) $args['notes'] : null,
            $admin,
        );

        $after = [
            'approval_status' => $updated->approval_status->value,
            'approval_notes' => $updated->approval_notes,
            'approved_by' => $updated->approved_by,
        ];

        return new ActionResult(
            "Pengajuan izin #{$updated->id} berhasil ".($updated->approval_status === ApprovalStatus::Approved ? 'disetujui.' : 'ditolak.'),
            $before,
            $after,
        );
    }
}
