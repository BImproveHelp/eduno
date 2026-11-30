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
 * @property int $department_id
 * @property string $course_code
 * @property string $course_name
 * @property string $course_type
 * @property int $total_semesters
 * @property bool $status
 * @property Department $department
 * @property string|null $course_image
 * @property string|null $course_brochure
 */
#[Fillable([
    'department_id', 'course_code', 'course_name', 'short_name', 'registration_under',
    'course_type', 'duration', 'duration_type', 'total_semesters', 'course_fee',
    'admission_fee', 'exam_fee', 'registration_fee', 'seat_capacity', 'description',
    'course_image', 'course_brochure', 'status',
])]
class Course extends Model
{
    use SoftDeletes;

    protected static function booted(): void
    {
        $clear = fn (Course $course) => self::forgetListCache($course->user_id);
        static::saved($clear);
        static::deleted($clear);
        static::restored($clear);
    }

    public static function forgetListCache(int $userId): void
    {
        Cache::forget(self::listCacheKey($userId, false));
        Cache::forget(self::listCacheKey($userId, true));
    }

    public static function listCacheKey(int $userId, bool $bin): string
    {
        return 'users:'.$userId.':courses:'.($bin ? 'bin' : 'active').':first-page';
    }

    protected function casts(): array
    {
        return ['status' => 'boolean'];
    }

    /** @return BelongsTo<Department, $this> */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class)->withTrashed();
    }

    /** @return HasMany<AcademicClass, $this> */
    public function academicClasses(): HasMany
    {
        return $this->hasMany(AcademicClass::class);
    }

    /** @return HasMany<CourseSemester, $this> */
    public function semesters(): HasMany
    {
        return $this->hasMany(CourseSemester::class);
    }
}
