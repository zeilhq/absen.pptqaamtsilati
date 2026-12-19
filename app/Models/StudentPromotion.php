<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $student_id
 * @property int|null $from_academic_group_id
 * @property int|null $to_academic_group_id
 * @property int $year
 * @property string $status
 * @property array<int, array{key: string, label: string, admin: bool, leader: bool}>|null $checklist
 * @property int|null $admin_by
 * @property int|null $leader_by
 * @property Carbon|null $admin_checked_at
 * @property Carbon|null $leader_checked_at
 * @property string|null $notes
 * @property Carbon|null $notified_at
 * @property Carbon|null $promoted_at
 */
#[Fillable([
    'student_id', 'from_academic_group_id', 'to_academic_group_id', 'year', 'status', 'checklist',
    'admin_by', 'leader_by', 'admin_checked_at', 'leader_checked_at', 'notes', 'notified_at', 'promoted_at',
])]
class StudentPromotion extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'checklist' => 'array',
            'year' => 'integer',
            'admin_checked_at' => 'datetime',
            'leader_checked_at' => 'datetime',
            'notified_at' => 'datetime',
            'promoted_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * @return BelongsTo<AcademicGroup, $this>
     */
    public function fromAcademicGroup(): BelongsTo
    {
        return $this->belongsTo(AcademicGroup::class, 'from_academic_group_id');
    }

    /**
     * @return BelongsTo<AcademicGroup, $this>
     */
    public function toAcademicGroup(): BelongsTo
    {
        return $this->belongsTo(AcademicGroup::class, 'to_academic_group_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function leader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'leader_by');
    }
}
