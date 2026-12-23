<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property string|null $description
 * @property string|null $code
 * @property int|null $leader_id
 * @property int $sort_order
 * @property array<int, array{key: string, label: string, role: string}>|null $promotion_requirements
 */
#[Fillable(['name', 'description', 'code', 'leader_id', 'sort_order', 'promotion_requirements'])]
class AcademicGroup extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'promotion_requirements' => 'array',
        ];
    }

    /**
     * @return HasMany<TeachingGroup, $this>
     */
    public function teachingGroups(): HasMany
    {
        return $this->hasMany(TeachingGroup::class);
    }

    /**
     * @return HasMany<AcademicLevel, $this>
     */
    public function levels(): HasMany
    {
        return $this->hasMany(AcademicLevel::class)->orderBy('order');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function leader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'leader_id');
    }

    /**
     * @return HasMany<Student, $this>
     */
    public function currentStudents(): HasMany
    {
        return $this->hasMany(Student::class, 'current_academic_group_id');
    }

    /**
     * @return HasMany<StudentTest, $this>
     */
    public function tests(): HasMany
    {
        return $this->hasMany(StudentTest::class);
    }

    /**
     * @return HasMany<StudentPromotion, $this>
     */
    public function incomingPromotions(): HasMany
    {
        return $this->hasMany(StudentPromotion::class, 'to_academic_group_id');
    }

    /**
     * @return HasMany<AcademicGroupTeacher, $this>
     */
    public function memberships(): HasMany
    {
        return $this->hasMany(AcademicGroupTeacher::class);
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function teachers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'academic_group_teachers', 'academic_group_id', 'teacher_id')
            ->withPivot(['is_own_group', 'can_input_tests'])
            ->withTimestamps();
    }
}
