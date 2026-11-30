<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $user_id
 * @property int $curriculum_lesson_id
 * @property string $title
 * @property string $material_type
 * @property string|null $url
 * @property string|null $file_path
 */
#[Fillable(['curriculum_lesson_id', 'title', 'material_type', 'url', 'file_path'])]
class LearningMaterial extends Model
{
    /** @return BelongsTo<CurriculumLesson, $this> */
    public function lesson(): BelongsTo
    {
        return $this->belongsTo(CurriculumLesson::class, 'curriculum_lesson_id');
    }
}
