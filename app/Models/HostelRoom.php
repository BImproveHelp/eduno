<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $user_id
 * @property int $hostel_floor_id
 * @property string $room_number
 */
#[Fillable(['hostel_floor_id', 'room_number'])]
class HostelRoom extends Model
{
    public function floor(): BelongsTo
    {
        return $this->belongsTo(HostelFloor::class, 'hostel_floor_id');
    }

    public function beds(): HasMany
    {
        return $this->hasMany(HostelBed::class);
    }
}
