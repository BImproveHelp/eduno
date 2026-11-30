<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $user_id
 * @property int $course_id
 * @property int $number
 * @property string|null $name
 */
#[Fillable(['course_id', 'number', 'name'])]
class CourseSemester extends Model
{
    /** @return BelongsTo<Course, $this> */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /** @return HasMany<CourseSubject, $this> */
    public function courseSubjects(): HasMany
    {
        return $this->hasMany(CourseSubject::class);
    }

    /** @return HasMany<CourseOutcome, $this> */
    public function outcomes(): HasMany
    {
        return $this->hasMany(CourseOutcome::class);
    }

    /** @return HasMany<Syllabus, $this> */
    public function syllabi(): HasMany
    {
        return $this->hasMany(Syllabus::class);
    }

    /** @return HasMany<CurriculumUnit, $this> */
    public function units(): HasMany
    {
        return $this->hasMany(CurriculumUnit::class);
    }
}
