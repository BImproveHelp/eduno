<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $title
 * @property string $category
 * @property CarbonInterface $starts_on
 * @property CarbonInterface $ends_on
 */
#[Fillable(['academic_session_id', 'category', 'title', 'starts_on', 'ends_on', 'starts_time', 'ends_time', 'details'])]
class AcademicCalendarEvent extends Model
{
    protected function casts(): array
    {
        return ['starts_on' => 'date', 'ends_on' => 'date'];
    }

    /** @return BelongsTo<AcademicSession, $this> */
    public function academicSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class);
    }
}
