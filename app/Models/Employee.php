<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Cache;

/**
 * @property int $id
 * @property int $user_id
 * @property int $department_id
 * @property int $designation_id
 * @property string $employee_code
 * @property string $first_name
 * @property string|null $middle_name
 * @property string $last_name
 * @property string $status
 * @property string|null $photo
 * @property string|null $resume
 * @property Department $department
 * @property Designation $designation
 */
#[Fillable([
    'department_id', 'designation_id', 'category', 'employee_code', 'first_name', 'middle_name',
    'last_name', 'gender', 'date_of_birth', 'employment_type', 'joining_date', 'qualification',
    'experience', 'email', 'phone', 'alternative_phone', 'current_address', 'permanent_address',
    'photo', 'resume', 'status',
])]
class Employee extends Model
{
    use SoftDeletes;

    public const CATEGORIES = ['teaching', 'non_teaching', 'contractual'];

    protected static function booted(): void
    {
        $clear = fn (Employee $employee) => self::forgetListCache($employee->user_id);
        static::saved($clear);
        static::deleted($clear);
        static::restored($clear);
    }

    public static function forgetListCache(int $userId): void
    {
        foreach (self::CATEGORIES as $category) {
            foreach ([false, true] as $bin) {
                Cache::forget(self::listCacheKey($userId, $category, $bin));
            }
        }
    }

    public static function listCacheKey(int $userId, string $category, bool $bin): string
    {
        return 'users:'.$userId.':employees:'.$category.':'.($bin ? 'bin' : 'active').':first-page';
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class)->withTrashed();
    }

    public function designation(): BelongsTo
    {
        return $this->belongsTo(Designation::class)->withTrashed();
    }
}
