<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['academic_group_id', 'teacher_id', 'is_own_group'])]
class AcademicGroupTeacher extends Model
{
    protected function casts(): array
    {
        return [
            'is_own_group' => 'boolean',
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
     * @return BelongsTo<User, $this>
     */
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }
}
