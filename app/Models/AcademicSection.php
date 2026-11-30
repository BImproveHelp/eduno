<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['academic_batch_id', 'name'])]
class AcademicSection extends Model
{
    /** @return BelongsTo<AcademicBatch, $this> */
    public function academicBatch(): BelongsTo
    {
        return $this->belongsTo(AcademicBatch::class);
    }
}
