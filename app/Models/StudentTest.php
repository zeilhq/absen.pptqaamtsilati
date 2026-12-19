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
 * @property int|null $academic_group_id
 * @property int|null $academic_level_id
 * @property int|null $teaching_group_id
 * @property string $test_name
 * @property string|null $stage
 * @property string|null $score
 * @property string $result
 * @property int $attempt_number
 * @property string|null $notes
 * @property Carbon $test_date
 * @property int|null $created_by
 */
#[Fillable([
    'student_id', 'academic_group_id', 'academic_level_id', 'teaching_group_id',
    'test_name', 'stage', 'score', 'result', 'attempt_number', 'notes', 'test_date', 'created_by',
])]
class StudentTest extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'test_date' => 'date:Y-m-d',
            'attempt_number' => 'integer',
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
    public function academicGroup(): BelongsTo
    {
        return $this->belongsTo(AcademicGroup::class);
    }

    /**
     * @return BelongsTo<AcademicLevel, $this>
     */
    public function level(): BelongsTo
    {
        return $this->belongsTo(AcademicLevel::class, 'academic_level_id');
    }

    /**
     * @return BelongsTo<TeachingGroup, $this>
     */
    public function teachingGroup(): BelongsTo
    {
        return $this->belongsTo(TeachingGroup::class);
    }

    public function resultLabel(): string
    {
        return match ($this->result) {
            'lulus' => 'Lulus',
            'gagal' => 'Gagal',
            'her' => 'HER',
            default => ucfirst($this->result),
        };
    }
}
