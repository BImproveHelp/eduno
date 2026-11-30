<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * @property int $id
 * @property int $user_id
 * @property string $code
 * @property string $name
 * @property string $type
 * @property int|null $capacity
 * @property bool $active
 */
#[Fillable(['code', 'name', 'type', 'capacity', 'active'])]
class TimetableRoom extends Model
{
    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    protected static function booted(): void
    {
        $clear = fn (self $room) => Cache::forget('users:'.$room->user_id.':timetable-rooms:first-page');
        static::saved($clear);
        static::deleted($clear);
    }
}
