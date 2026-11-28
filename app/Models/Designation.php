<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Cache;

/**
 * @property int $id
 * @property int $user_id
 * @property string $designation_name
 */
#[Fillable(['designation_code', 'designation_name', 'description', 'status'])]
class Designation extends Model
{
    use SoftDeletes;

    protected static function booted(): void
    {
        $clear = function (Designation $designation): void {
            foreach ([false, true] as $bin) {
                Cache::forget(self::listCacheKey($designation->user_id, $bin));
            }
            Employee::forgetListCache($designation->user_id);
        };
        static::saved($clear);
        static::deleted($clear);
        static::restored($clear);
    }

    public static function listCacheKey(int $userId, bool $bin): string
    {
        return 'users:'.$userId.':designations:'.($bin ? 'bin' : 'active').':first-page';
    }

    protected function casts(): array
    {
        return ['status' => 'boolean'];
    }

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }
}
