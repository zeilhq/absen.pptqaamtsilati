<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $academic_group_id
 * @property string $name
 * @property int $order
 */
#[Fillable(['academic_group_id', 'name', 'order'])]
class AcademicLevel extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'order' => 'integer',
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
     * @return HasMany<Student, $this>
     */
    public function students(): HasMany
    {
        return $this->hasMany(Student::class, 'current_level_id');
    }

    /**
     * @return HasMany<TeachingGroup, $this>
     */
    public function teachingGroups(): HasMany
    {
        return $this->hasMany(TeachingGroup::class, 'academic_level_id');
    }
}
