<?php

namespace App\Models;

use App\Enums\StudentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $nis
 * @property string $name
 * @property string|null $birth_place
 * @property Carbon|null $birth_date
 * @property StudentStatus $status
 * @property string|null $photo_path
 * @property string|null $address
 * @property string|null $parent_name
 * @property string|null $guardian_phone
 * @property string|null $class_level
 * @property string|null $dormitory
 * @property string|null $stifin
 * @property int|null $current_academic_group_id
 * @property int|null $current_level_id
 * @property string $promotion_status
 */
#[Fillable([
    'nis', 'name', 'birth_place', 'birth_date', 'status', 'photo_path', 'address', 'parent_name',
    'guardian_phone', 'class_level', 'dormitory', 'stifin', 'current_academic_group_id', 'current_level_id',
    'promotion_status',
])]
class Student extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'status' => StudentStatus::class,
            'birth_date' => 'date',
        ];
    }

    /**
     * @return BelongsToMany<TeachingGroup, $this>
     */
    public function teachingGroups(): BelongsToMany
    {
        return $this->belongsToMany(TeachingGroup::class, 'teaching_group_students')->withTimestamps();
    }

    /**
     * @return HasMany<StudentAttendance, $this>
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(StudentAttendance::class);
    }

    /**
     * @return BelongsTo<AcademicGroup, $this>
     */
    public function currentAcademicGroup(): BelongsTo
    {
        return $this->belongsTo(AcademicGroup::class, 'current_academic_group_id');
    }

    /**
     * @return BelongsTo<AcademicLevel, $this>
     */
    public function currentLevel(): BelongsTo
    {
        return $this->belongsTo(AcademicLevel::class, 'current_level_id');
    }

    /**
     * @return HasMany<StudentTest, $this>
     */
    public function tests(): HasMany
    {
        return $this->hasMany(StudentTest::class)->orderBy('test_date')->orderBy('attempt_number');
    }

    /**
     * @return HasMany<StudentPromotion, $this>
     */
    public function promotions(): HasMany
    {
        return $this->hasMany(StudentPromotion::class)->orderByDesc('year');
    }
}
