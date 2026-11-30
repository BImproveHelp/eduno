<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $user_id
 * @property int $curriculum_unit_id
 * @property string $title
 */
#[Fillable(['curriculum_unit_id', 'title', 'content', 'position'])]
class CurriculumLesson extends Model
{
    /** @return BelongsTo<CurriculumUnit, $this> */
    public function curriculumUnit(): BelongsTo
    {
        return $this->belongsTo(CurriculumUnit::class);
    }

    /** @return HasMany<LearningMaterial, $this> */
    public function learningMaterials(): HasMany
    {
        return $this->hasMany(LearningMaterial::class);
    }
}
