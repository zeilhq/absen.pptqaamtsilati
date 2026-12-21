<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int|null $academic_group_id
 * @property CarbonInterface $holiday_date
 * @property int $kbm_schedule_id
 * @property string $reason
 * @property int|null $created_by
 */
#[Fillable(['academic_group_id', 'holiday_date', 'kbm_schedule_id', 'reason', 'created_by'])]
class KbmHoliday extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'holiday_date' => 'date',
        ];
    }

    /**
     * @return BelongsTo<AcademicGroup, $this>
     */
    public function academicGroup(): BelongsTo
    {
        return $this->belongsTo(AcademicGroup::class);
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
