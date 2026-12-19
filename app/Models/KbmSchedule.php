<?php

namespace App\Models;

use Database\Factories\KbmScheduleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int|null $teacher_id
 * @property int|null $teaching_group_id
 * @property int|null $academic_group_id
 * @property int $day_of_week
 * @property string $start_time
 * @property string $end_time
 * @property bool $is_custom
 */
#[Fillable(['teacher_id', 'teaching_group_id', 'academic_group_id', 'day_of_week', 'start_time', 'end_time', 'is_custom'])]
class KbmSchedule extends Model
{
    /** @use HasFactory<KbmScheduleFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'day_of_week' => 'integer',
            'is_custom' => 'boolean',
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
     * @return BelongsTo<AcademicGroup, $this>
     */
    public function academicGroup(): BelongsTo
    {
        return $this->belongsTo(AcademicGroup::class);
    }

    /**
     * @return BelongsTo<TeachingGroup, $this>
     */
    public function teachingGroup(): BelongsTo
    {
        return $this->belongsTo(TeachingGroup::class);
    }

    public function isGeneral(): bool
    {
        return $this->teacher_id === null;
    }

    public function timeRange(): string
    {
        return substr($this->start_time, 0, 5).'–'.substr($this->end_time, 0, 5);
    }
}
