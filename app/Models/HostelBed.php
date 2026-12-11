<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property int $user_id
 * @property int $hostel_room_id
 * @property string $bed_number
 * @property string $price
 */
#[Fillable(['bed_number', 'price'])]
class HostelBed extends Model
{
    public function room(): BelongsTo
    {
        return $this->belongsTo(HostelRoom::class, 'hostel_room_id');
    }

    /** The resident currently occupying this bed, if any. */
    public function resident(): HasOne
    {
        return $this->hasOne(HostelResident::class, 'occupied_bed_id');
    }

    protected function casts(): array
    {
        return ['price' => 'decimal:2'];
    }
}
