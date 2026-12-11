<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

/**
 * @property int $id
 * @property int $user_id
 * @property string $name
 * @property int $level
 */
#[Fillable(['name', 'level'])]
class HostelFloor extends Model
{
    public function rooms(): HasMany
    {
        return $this->hasMany(HostelRoom::class);
    }

    public function beds(): HasManyThrough
    {
        return $this->hasManyThrough(HostelBed::class, HostelRoom::class);
    }

    protected function casts(): array
    {
        return ['level' => 'integer'];
    }
}
