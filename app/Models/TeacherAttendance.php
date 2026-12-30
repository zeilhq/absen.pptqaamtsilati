<?php

namespace App\Models;

use App\Enums\ApprovalStatus;
use App\Enums\AttendanceSource;
use App\Enums\AttendanceStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $teacher_id
 * @property int|null $kbm_schedule_id
 * @property Carbon $attendance_date
 * @property AttendanceStatus $status
 * @property string|null $reason
 * @property string|null $class_notes
 * @property AttendanceSource $source
 * @property ApprovalStatus $approval_status
 * @property int $input_by
 * @property int|null $approved_by
 * @property string|null $approval_notes
 */
#[Fillable([
    'teacher_id', 'kbm_schedule_id', 'attendance_date', 'status', 'reason', 'class_notes', 'source',
    'approval_status', 'input_by', 'approved_by', 'approval_notes',
])]
class TeacherAttendance extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'attendance_date' => 'date:Y-m-d',
            'status' => AttendanceStatus::class,
            'source' => AttendanceSource::class,
            'approval_status' => ApprovalStatus::class,
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    /**
     * @return BelongsTo<KbmSchedule, $this>
     */
    public function schedule(): BelongsTo
    {
        return $this->belongsTo(KbmSchedule::class, 'kbm_schedule_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function inputter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'input_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * @return MorphMany<WaNotificationLog, $this>
     */
    public function waLogs(): MorphMany
    {
        return $this->morphMany(WaNotificationLog::class, 'notifiable');
    }

    /**
     * @return MorphMany<TelegramNotificationLog, $this>
     */
    public function telegramLogs(): MorphMany
    {
        return $this->morphMany(TelegramNotificationLog::class, 'notifiable');
    }

    /**
     * Aggregate WhatsApp delivery state for UI badges.
     *
     * @return array{status: string|null, sent: int, pending: int, failed: int}
     */
    public function waSummary(): array
    {
        $logs = $this->relationLoaded('waLogs') ? $this->waLogs : $this->waLogs()->get();
        $sent = $logs->where('status', 'sent')->count();
        $pending = $logs->where('status', 'pending')->count();
        $failed = $logs->where('status', 'failed')->count();

        $status = match (true) {
            $logs->isEmpty() => null,
            $pending > 0 => 'pending',
            $failed > 0 => 'failed',
            default => 'sent',
        };

        return ['status' => $status, 'sent' => $sent, 'pending' => $pending, 'failed' => $failed];
    }
}
