<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['course_semester_id', 'code', 'title', 'description'])]
class CourseOutcome extends Model
{
    /** @return BelongsTo<CourseSemester, $this> */
    public function courseSemester(): BelongsTo
    {
        return $this->belongsTo(CourseSemester::class);
    }
}
