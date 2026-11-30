<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property int|null $academic_session_id
 * @property int|null $course_id
 * @property string $enquiry_no
 * @property string $student_name
 * @property string|null $guardian_name
 * @property string $phone
 * @property string|null $email
 * @property string $source
 * @property Carbon $enquiry_date
 * @property Carbon|null $next_follow_up_on
 * @property string $status
 * @property string|null $notes
 */
#[Fillable([
    'academic_session_id', 'course_id', 'enquiry_no', 'student_name', 'guardian_name', 'phone', 'email',
    'source', 'enquiry_date', 'next_follow_up_on', 'status', 'notes',
])]
class AdmissionEnquiry extends Model
{
    use SoftDeletes;

    public const SOURCES = ['walk_in', 'phone', 'website', 'referral', 'social_media', 'advertisement', 'other'];

    public const STATUSES = ['new', 'contacted', 'follow_up', 'converted', 'closed'];

    protected function casts(): array
    {
        return ['enquiry_date' => 'date', 'next_follow_up_on' => 'date'];
    }

    /** @return BelongsTo<Course, $this> */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class)->withTrashed();
    }

    /** @return BelongsTo<AcademicSession, $this> */
    public function academicSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class);
    }

    /** @return HasMany<AdmissionEnquiryFollowUp, $this> */
    public function followUps(): HasMany
    {
        return $this->hasMany(AdmissionEnquiryFollowUp::class);
    }

    /** @return HasOne<AdmissionApplication, $this> */
    public function application(): HasOne
    {
        return $this->hasOne(AdmissionApplication::class);
    }
}
