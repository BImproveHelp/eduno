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
 * @property int|null $admission_enquiry_id
 * @property string $application_no
 * @property string $channel
 * @property int $academic_session_id
 * @property int $course_id
 * @property int|null $academic_class_id
 * @property string $first_name
 * @property string|null $middle_name
 * @property string|null $last_name
 * @property Carbon $date_of_birth
 * @property string $phone
 * @property string $guardian_phone
 * @property string|null $photo_path
 * @property string $status
 * @property Carbon|null $submitted_at
 * @property string|null $review_remarks
 * @property Course $course
 * @property AcademicSession $academicSession
 */
#[Fillable([
    'admission_enquiry_id', 'application_no', 'channel', 'academic_session_id', 'course_id', 'academic_class_id',
    'first_name', 'middle_name', 'last_name', 'gender', 'date_of_birth', 'blood_group', 'category', 'religion',
    'nationality', 'aadhar_number', 'email', 'phone', 'father_name', 'mother_name', 'guardian_name',
    'guardian_relation', 'guardian_phone', 'guardian_email', 'guardian_occupation', 'annual_income',
    'current_address', 'permanent_address', 'city', 'district', 'state', 'country', 'pincode', 'photo_path',
    'status', 'submitted_at',
])]
class AdmissionApplication extends Model
{
    use SoftDeletes;

    public const STATUSES = ['draft', 'submitted', 'under_review', 'approved', 'rejected', 'waitlisted', 'registered'];

    public const EDITABLE_STATUSES = ['draft', 'submitted', 'under_review', 'waitlisted'];

    /** Allowed review decisions: target status => statuses it may be applied from. */
    public const TRANSITIONS = [
        'under_review' => ['submitted', 'waitlisted', 'rejected'],
        'approved' => ['submitted', 'under_review', 'waitlisted'],
        'rejected' => ['submitted', 'under_review', 'waitlisted'],
        'waitlisted' => ['submitted', 'under_review'],
    ];

    public const DOCUMENT_TYPES = [
        'birth_certificate' => 'Birth certificate',
        'marksheet' => 'Last marksheet',
        'transfer_certificate' => 'Transfer certificate',
        'aadhar' => 'Aadhaar card',
        'caste_certificate' => 'Caste certificate',
        'income_certificate' => 'Income certificate',
        'migration_certificate' => 'Migration certificate',
        'other' => 'Other document',
    ];

    public const PERSON_FIELDS = [
        'first_name', 'middle_name', 'last_name', 'gender', 'date_of_birth', 'blood_group', 'category', 'religion',
        'nationality', 'aadhar_number', 'email', 'phone', 'current_address', 'permanent_address', 'city',
        'district', 'state', 'country', 'pincode',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'aadhar_number' => 'encrypted',
            'annual_income' => 'decimal:2',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    public function fullName(): string
    {
        return implode(' ', array_filter([$this->first_name, $this->middle_name, $this->last_name], fn ($part) => $part !== null && $part !== ''));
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

    /** @return BelongsTo<AcademicClass, $this> */
    public function academicClass(): BelongsTo
    {
        return $this->belongsTo(AcademicClass::class);
    }

    /** @return BelongsTo<AdmissionEnquiry, $this> */
    public function enquiry(): BelongsTo
    {
        return $this->belongsTo(AdmissionEnquiry::class, 'admission_enquiry_id')->withTrashed();
    }

    /** @return HasMany<AdmissionApplicationEducation, $this> */
    public function educations(): HasMany
    {
        return $this->hasMany(AdmissionApplicationEducation::class);
    }

    /** @return HasMany<AdmissionApplicationDocument, $this> */
    public function documents(): HasMany
    {
        return $this->hasMany(AdmissionApplicationDocument::class);
    }

    /** @return HasMany<AdmissionStatusHistory, $this> */
    public function statusHistories(): HasMany
    {
        return $this->hasMany(AdmissionStatusHistory::class)->latest('id');
    }

    /** @return HasOne<Student, $this> */
    public function student(): HasOne
    {
        return $this->hasOne(Student::class)->withTrashed();
    }
}
