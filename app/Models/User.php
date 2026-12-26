<?php

namespace App\Models;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string|null $username
 * @property string $email
 * @property UserRole $role
 * @property bool $is_active
 * @property bool $pending_approval
 * @property string|null $pending_note
 * @property string|null $wa_number
 * @property string|null $photo_path
 * @property string|null $position
 * @property string|null $division
 * @property string|null $address
 * @property string|null $telegram_chat_id
 * @property string|null $google_id
 * @property string|null $google_email
 * @property string|null $google_avatar
 * @property Carbon|null $google_connected_at
 * @property string $password
 * @property Carbon|null $email_verified_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'name', 'username', 'email', 'role', 'is_active', 'pending_approval', 'pending_note',
    'wa_number', 'password', 'email_verified_at',
    'photo_path', 'position', 'division', 'address', 'telegram_chat_id',
    'google_id', 'google_email', 'google_avatar', 'google_connected_at',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'google_connected_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_active' => 'boolean',
            'pending_approval' => 'boolean',
        ];
    }

    /**
     * @param  Builder<User>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function isRole(UserRole ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    /**
     * @return HasMany<TeachingGroup, $this>
     */
    public function teachingGroups(): HasMany
    {
        return $this->hasMany(TeachingGroup::class, 'teacher_id');
    }

    /**
     * @return BelongsToMany<TeachingGroup, $this>
     */
    public function teachingGroupsViaPivot(): BelongsToMany
    {
        return $this->belongsToMany(TeachingGroup::class, 'teaching_group_teachers', 'user_id', 'teaching_group_id');
    }

    /**
     * @return HasMany<TeacherAttendance, $this>
     */
    public function teacherAttendances(): HasMany
    {
        return $this->hasMany(TeacherAttendance::class, 'teacher_id');
    }

    /**
     * @return HasMany<AcademicGroupTeacher, $this>
     */
    public function academicGroupMemberships(): HasMany
    {
        return $this->hasMany(AcademicGroupTeacher::class, 'teacher_id');
    }

    /**
     * Academic group ids the user belongs to. Empty array means "not restricted".
     *
     * @return array<int, int>
     */
    public function academicGroupIds(): array
    {
        return $this->academicGroups()->pluck('academic_groups.id')->all();
    }

    /**
     * @return HasMany<AcademicGroup, $this>
     */
    public function ledAcademicGroups(): HasMany
    {
        return $this->hasMany(AcademicGroup::class, 'leader_id');
    }

    /**
     * @return BelongsToMany<AcademicGroup, $this>
     */
    public function academicGroups(): BelongsToMany
    {
        return $this->belongsToMany(AcademicGroup::class, 'academic_group_teachers', 'teacher_id', 'academic_group_id')
            ->withPivot(['is_own_group', 'can_input_tests'])
            ->withTimestamps();
    }

    /**
     * Academic group IDs where this user is explicitly permitted to input tests.
     *
     * @return array<int, int>
     */
    public function testInputAcademicGroupIds(): array
    {
        return $this->academicGroups()
            ->wherePivot('can_input_tests', true)
            ->pluck('academic_groups.id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }
}
