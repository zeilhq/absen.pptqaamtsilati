<?php

namespace App\Models;

use App\Enums\AttendanceStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $student_id
 * @property int $teaching_group_id
 * @property int|null $kbm_schedule_id
 * @property int $recorded_by
 * @property Carbon $attendance_date
 * @property AttendanceStatus $status
 * @property string $notes
 * @property bool $is_followed_up
 * @property string|null $follow_up_notes
 * @property int|null $followed_up_by
 * @property Carbon|null $followed_up_at
 */
#[Fillable([
    'student_id',
    'teaching_group_id',
    'kbm_schedule_id',
    'recorded_by',
    'attendance_date',
    'status',
    'notes',
    'setoran',
    'is_followed_up',
    'follow_up_notes',
    'followed_up_by',
    'followed_up_at',
])]
class StudentAttendance extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'attendance_date' => 'date:Y-m-d',
            'status' => AttendanceStatus::class,
            'is_followed_up' => 'boolean',
            'followed_up_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function followedUpBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'followed_up_by');
    }

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * @return BelongsTo<TeachingGroup, $this>
     */
    public function teachingGroup(): BelongsTo
    {
        return $this->belongsTo(TeachingGroup::class);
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
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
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
}
