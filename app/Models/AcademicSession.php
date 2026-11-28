<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;

/**
 * @property int $id
 * @property int $user_id
 * @property string $start_year
 * @property string $end_year
 */
#[Fillable(['start_year', 'end_year'])]
class AcademicSession extends Model
{
    protected static function booted(): void
    {
        static::saved(fn (AcademicSession $session) => Cache::forget(self::firstPageCacheKey($session->user_id)));
        static::deleted(fn (AcademicSession $session) => Cache::forget(self::firstPageCacheKey($session->user_id)));
    }

    public static function firstPageCacheKey(int $userId): string
    {
        return 'users:'.$userId.':academic-sessions:first-page';
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
