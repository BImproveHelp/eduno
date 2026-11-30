<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $user_id
 * @property string $subject_code
 * @property string $name
 * @property bool $status
 */
#[Fillable(['subject_code', 'name', 'description', 'status'])]
class Subject extends Model
{
    protected function casts(): array
    {
        return ['status' => 'boolean'];
    }

    /** @return HasMany<CourseSubject, $this> */
    public function courseSubjects(): HasMany
    {
        return $this->hasMany(CourseSubject::class);
    }
}
