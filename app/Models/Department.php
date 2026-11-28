<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Cache;

/**
 * @property int $id
 * @property int $user_id
 * @property string $department_code
 * @property string $department_name
 */
#[Fillable([
    'department_code', 'department_name', 'short_name', 'department_type', 'description',
    'head_of_department', 'contact_email', 'contact_phone', 'office_location', 'status',
])]
class Department extends Model
{
    use SoftDeletes;

    protected static function booted(): void
    {
        $clearCache = function (Department $department): void {
            Cache::forget(self::firstPageCacheKey($department->user_id, false));
            Cache::forget(self::firstPageCacheKey($department->user_id, true));
            Course::forgetListCache($department->user_id);
            Employee::forgetListCache($department->user_id);
        };

        static::saved($clearCache);
        static::deleted($clearCache);
        static::restored($clearCache);
        static::forceDeleted($clearCache);
    }

    public static function firstPageCacheKey(int $userId, bool $bin): string
    {
        return 'users:'.$userId.':departments:'.($bin ? 'bin' : 'active').':first-page';
    }

    protected function casts(): array
    {
        return ['status' => 'boolean'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<Course, $this> */
    public function courses(): HasMany
    {
        return $this->hasMany(Course::class);
    }

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }
}
