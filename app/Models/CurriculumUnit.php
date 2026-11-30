<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $user_id
 * @property int $course_semester_id
 * @property string $title
 */
#[Fillable(['course_semester_id', 'title', 'content', 'position'])]
class CurriculumUnit extends Model
{
    /** @return BelongsTo<CourseSemester, $this> */
    public function courseSemester(): BelongsTo
    {
        return $this->belongsTo(CourseSemester::class);
    }

    /** @return HasMany<CurriculumLesson, $this> */
    public function lessons(): HasMany
    {
        return $this->hasMany(CurriculumLesson::class);
    }
}
