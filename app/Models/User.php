<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string|null $phone
 * @property string $status
 * @property string|null $otp
 * @property Carbon|null $otp_expires_at
 * @property int $otp_attempts
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $remember_token
 * @property list<string>|null $enabled_modules
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token', 'otp'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ALWAYS_ENABLED_MODULES = ['dashboard'];

    /**
     * Route name patterns owned by each module. A route shared by several modules stays
     * reachable while any of them is enabled. Organisation information is not listed
     * because it is an account page that every module depends on.
     */
    public const MODULE_ROUTES = [
        'organisation' => ['academic-sessions.*', 'departments.*', 'courses.index', 'courses.data', 'courses.attachment', 'classes.index', 'sections.index', 'academic-content.calendar', 'academic-content.holidays', 'academic-content.accreditations'],
        'students' => ['admissions.*'],
        'staff' => ['employees.*', 'designations.*'],
        'academics' => ['courses.create', 'courses.data', 'courses.attachment', 'academic-management.*', 'academic-content.subjects', 'academic-content.subject-mapping', 'academic-content.syllabi', 'academic-content.outcomes', 'academic-content.units', 'academic-content.lessons', 'academic-content.materials', 'academic-content.material-download'],
        'timetable' => ['timetable.*'],
        'hostel' => ['hostel.*'],
        'inventory' => ['inventory.*'],
    ];

    /** @return list<string> */
    public static function modulesForRoute(string $routeName): array
    {
        return array_keys(array_filter(
            self::MODULE_ROUTES,
            fn (array $patterns) => Str::is($patterns, $routeName),
        ));
    }

    public function canUseRoute(string $routeName): bool
    {
        $modules = self::modulesForRoute($routeName);

        return $modules === [] || array_intersect($modules, array_keys($this->navigationGroups())) !== [];
    }

    /**
     * Navigation groups the user chose in Application settings; null means every module.
     *
     * @return array<string, array<string, mixed>>
     */
    public function navigationGroups(): array
    {
        $groups = config('navigation');
        if ($this->enabled_modules === null) {
            return $groups;
        }
        $enabled = [...self::ALWAYS_ENABLED_MODULES, ...$this->enabled_modules];

        return array_filter($groups, fn (string $key) => \in_array($key, $enabled, true), ARRAY_FILTER_USE_KEY);
    }

    /** @return HasOne<Organisation, $this> */
    public function organisation(): HasOne
    {
        return $this->hasOne(Organisation::class);
    }

    /** @return HasMany<AcademicSession, $this> */
    public function academicSessions(): HasMany
    {
        return $this->hasMany(AcademicSession::class);
    }

    /** @return HasMany<Department, $this> */
    public function departments(): HasMany
    {
        return $this->hasMany(Department::class);
    }

    /** @return HasMany<Course, $this> */
    public function courses(): HasMany
    {
        return $this->hasMany(Course::class);
    }

    /** @return HasMany<AcademicClass, $this> */
    public function academicClasses(): HasMany
    {
        return $this->hasMany(AcademicClass::class);
    }

    /** @return HasMany<CourseSemester, $this> */
    public function courseSemesters(): HasMany
    {
        return $this->hasMany(CourseSemester::class);
    }

    /** @return HasMany<AcademicBatch, $this> */
    public function academicBatches(): HasMany
    {
        return $this->hasMany(AcademicBatch::class);
    }

    /** @return HasMany<AcademicSection, $this> */
    public function academicSections(): HasMany
    {
        return $this->hasMany(AcademicSection::class);
    }

    /** @return HasMany<AcademicCalendarEvent, $this> */
    public function academicCalendarEvents(): HasMany
    {
        return $this->hasMany(AcademicCalendarEvent::class);
    }

    /** @return HasMany<Accreditation, $this> */
    public function accreditations(): HasMany
    {
        return $this->hasMany(Accreditation::class);
    }

    /** @return HasMany<Subject, $this> */
    public function subjects(): HasMany
    {
        return $this->hasMany(Subject::class);
    }

    /** @return HasMany<CourseSubject, $this> */
    public function courseSubjects(): HasMany
    {
        return $this->hasMany(CourseSubject::class);
    }

    /** @return HasMany<Syllabus, $this> */
    public function syllabi(): HasMany
    {
        return $this->hasMany(Syllabus::class);
    }

    /** @return HasMany<CourseOutcome, $this> */
    public function courseOutcomes(): HasMany
    {
        return $this->hasMany(CourseOutcome::class);
    }

    /** @return HasMany<CurriculumUnit, $this> */
    public function curriculumUnits(): HasMany
    {
        return $this->hasMany(CurriculumUnit::class);
    }

    /** @return HasMany<CurriculumLesson, $this> */
    public function curriculumLessons(): HasMany
    {
        return $this->hasMany(CurriculumLesson::class);
    }

    /** @return HasMany<LearningMaterial, $this> */
    public function learningMaterials(): HasMany
    {
        return $this->hasMany(LearningMaterial::class);
    }

    public function designations(): HasMany
    {
        return $this->hasMany(Designation::class);
    }

    /** @return HasMany<Employee, $this> */
    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }

    /** @return HasMany<TimetableRoom, $this> */
    public function timetableRooms(): HasMany
    {
        return $this->hasMany(TimetableRoom::class);
    }

    /** @return HasMany<InventoryItem, $this> */
    public function inventoryItems(): HasMany
    {
        return $this->hasMany(InventoryItem::class);
    }

    /** @return HasMany<InventoryMovement, $this> */
    public function inventoryMovements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class);
    }

    /** @return HasMany<InventoryAssignment, $this> */
    public function inventoryAssignments(): HasMany
    {
        return $this->hasMany(InventoryAssignment::class);
    }

    /** @return HasMany<HostelFloor, $this> */
    public function hostelFloors(): HasMany
    {
        return $this->hasMany(HostelFloor::class);
    }

    /** @return HasMany<HostelRoom, $this> */
    public function hostelRooms(): HasMany
    {
        return $this->hasMany(HostelRoom::class);
    }

    /** @return HasMany<HostelBed, $this> */
    public function hostelBeds(): HasMany
    {
        return $this->hasMany(HostelBed::class);
    }

    /** @return HasMany<HostelResident, $this> */
    public function hostelResidents(): HasMany
    {
        return $this->hasMany(HostelResident::class);
    }

    /** @return HasMany<AdmissionEnquiry, $this> */
    public function admissionEnquiries(): HasMany
    {
        return $this->hasMany(AdmissionEnquiry::class);
    }

    /** @return HasMany<AdmissionApplication, $this> */
    public function admissionApplications(): HasMany
    {
        return $this->hasMany(AdmissionApplication::class);
    }

    /** @return HasMany<Student, $this> */
    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    /** @return HasOne<StudentIdSetting, $this> */
    public function studentIdSetting(): HasOne
    {
        return $this->hasOne(StudentIdSetting::class);
    }

    public function cachedOrganisation(): ?Organisation
    {
        $attributes = Cache::remember(
            'users:'.$this->id.':organisation:attributes',
            300,
            fn () => $this->organisation()->first()?->getAttributes(),
        );

        return $attributes === null ? null : (new Organisation)->newFromBuilder($attributes);
    }

    public function setAccountActive(bool $active): void
    {
        $this->status = $active ? 'active' : 'inactive';

        if ($active) {
            $this->email_verified_at ??= now();
            $this->otp = null;
            $this->otp_expires_at = null;
            $this->otp_attempts = 0;
        }

        $this->save();
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'otp_expires_at' => 'datetime',
            'password' => 'hashed',
            'enabled_modules' => 'array',
        ];
    }

    /**
     * Get the user's initials
     */
    public function initials(): string
    {
        $initials = Str::initials($this->name, true);

        return Str::length($initials) > 1
            ? Str::substr($initials, 0, 1).Str::substr($initials, -1)
            : $initials;
    }
}
