<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['course_semester_id', 'title', 'content'])]
class Syllabus extends Model
{
    /** @return BelongsTo<CourseSemester, $this> */
    public function courseSemester(): BelongsTo
    {
        return $this->belongsTo(CourseSemester::class);
    }
}
