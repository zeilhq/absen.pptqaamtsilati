<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property \Carbon\CarbonImmutable|null $substitution_date
 * @property int $teaching_group_id
 * @property int $original_teacher_id
 * @property int $substitute_teacher_id
 * @property int|null $kbm_schedule_id
 * @property string|null $reason
 * @property int|null $created_by
 */
#[Fillable([
    'substitution_date',
    'teaching_group_id',
    'original_teacher_id',
    'substitute_teacher_id',
    'kbm_schedule_id',
    'reason',
    'created_by',
])]
class TeacherSubstitution extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'substitution_date' => 'date',
        ];
    }

    /**
     * @return BelongsTo<TeachingGroup, $this>
     */
    public function teachingGroup(): BelongsTo
    {
        return $this->belongsTo(TeachingGroup::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function originalTeacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'original_teacher_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function substituteTeacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'substitute_teacher_id');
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
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
