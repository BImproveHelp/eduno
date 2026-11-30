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
 * @property int|null $admission_application_id
 * @property string|null $student_code
 * @property string $admission_no
 * @property Carbon $admission_date
 * @property int $academic_session_id
 * @property int $course_id
 * @property int $academic_class_id
 * @property int|null $academic_batch_id
 * @property int|null $academic_section_id
 * @property string|null $roll_number
 * @property string $first_name
 * @property string|null $middle_name
 * @property string|null $last_name
 * @property Carbon $date_of_birth
 * @property string|null $photo_path
 * @property string $status
 * @property Course $course
 * @property AcademicSession $academicSession
 * @property AcademicClass $academicClass
 * @property AcademicSection|null $academicSection
 */
#[Fillable([
    'admission_application_id', 'admission_no', 'admission_date', 'academic_session_id', 'course_id',
    'academic_class_id', 'academic_batch_id', 'academic_section_id', 'course_semester_id', 'roll_number',
    'first_name', 'middle_name', 'last_name', 'gender', 'date_of_birth', 'blood_group', 'category', 'religion',
    'nationality', 'aadhar_number', 'email', 'phone', 'current_address', 'permanent_address', 'city',
    'district', 'state', 'country', 'pincode', 'photo_path', 'status',
])]
class Student extends Model
{
    use SoftDeletes;

    public const STATUSES = ['active', 'inactive', 'passed_out', 'transferred', 'dropped'];

    protected function casts(): array
    {
        return ['admission_date' => 'date', 'date_of_birth' => 'date', 'aadhar_number' => 'encrypted'];
    }

    public function fullName(): string
    {
        return implode(' ', array_filter([$this->first_name, $this->middle_name, $this->last_name], fn ($part) => $part !== null && $part !== ''));
    }

    /** @return BelongsTo<AdmissionApplication, $this> */
    public function application(): BelongsTo
    {
        return $this->belongsTo(AdmissionApplication::class, 'admission_application_id')->withTrashed();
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

    /** @return BelongsTo<AcademicBatch, $this> */
    public function academicBatch(): BelongsTo
    {
        return $this->belongsTo(AcademicBatch::class);
    }

    /** @return BelongsTo<AcademicSection, $this> */
    public function academicSection(): BelongsTo
    {
        return $this->belongsTo(AcademicSection::class);
    }

    /** @return HasMany<StudentGuardian, $this> */
    public function guardians(): HasMany
    {
        return $this->hasMany(StudentGuardian::class);
    }

    /** @return HasMany<StudentEducation, $this> */
    public function educations(): HasMany
    {
        return $this->hasMany(StudentEducation::class);
    }

    /** @return HasMany<StudentDocument, $this> */
    public function documents(): HasMany
    {
        return $this->hasMany(StudentDocument::class);
    }

    /** @return HasOne<StudentMedicalRecord, $this> */
    public function medicalRecord(): HasOne
    {
        return $this->hasOne(StudentMedicalRecord::class);
    }

    /** @return HasMany<StudentIdHistory, $this> */
    public function idHistories(): HasMany
    {
        return $this->hasMany(StudentIdHistory::class);
    }
}
