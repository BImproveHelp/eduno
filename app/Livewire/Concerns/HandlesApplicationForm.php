<?php

namespace App\Livewire\Concerns;

use App\Models\AdmissionApplication;
use App\Models\AdmissionApplicationEducation;
use App\Models\User;
use App\Support\DocumentNumber;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use RuntimeException;
use Throwable;

trait HandlesApplicationForm
{
    public array $form = [
        'academic_session_id' => '', 'course_id' => '', 'academic_class_id' => '',
        'first_name' => '', 'middle_name' => '', 'last_name' => '', 'gender' => '', 'date_of_birth' => '',
        'blood_group' => '', 'category' => '', 'religion' => '', 'nationality' => 'Indian', 'aadhar_number' => '',
        'email' => '', 'phone' => '', 'father_name' => '', 'mother_name' => '', 'guardian_name' => '',
        'guardian_relation' => '', 'guardian_phone' => '', 'guardian_email' => '', 'guardian_occupation' => '',
        'annual_income' => '', 'current_address' => '', 'permanent_address' => '', 'city' => '', 'district' => '',
        'state' => '', 'country' => 'India', 'pincode' => '',
    ];

    public array $educations = [];

    public $photo = null;

    public array $documents = [];

    public string $formSection = 'personal';

    public static function applicationSections(): array
    {
        return [
            'personal' => 'Personal', 'guardian' => 'Guardian', 'academic' => 'Academic choice',
            'education' => 'Previous education', 'address' => 'Address', 'documents' => 'Documents & photo',
            'review' => 'Review & submit',
        ];
    }

    private const SECTION_FIELDS = [
        'personal' => ['first_name', 'middle_name', 'last_name', 'gender', 'date_of_birth', 'blood_group', 'category', 'religion', 'nationality', 'aadhar_number', 'email', 'phone'],
        'guardian' => ['father_name', 'mother_name', 'guardian_name', 'guardian_relation', 'guardian_phone', 'guardian_email', 'guardian_occupation', 'annual_income'],
        'academic' => ['academic_session_id', 'course_id', 'academic_class_id'],
        'address' => ['current_address', 'permanent_address', 'city', 'district', 'state', 'country', 'pincode'],
    ];

    public function showSection(string $section): void
    {
        abort_unless(isset(self::applicationSections()[$section]), 404);
        $this->formSection = $section;
    }

    public function updatedFormCourseId(): void
    {
        $this->form['academic_class_id'] = '';
    }

    public function addEducation(): void
    {
        if (count($this->educations) < 6) {
            $this->educations[] = array_merge(array_fill_keys(AdmissionApplicationEducation::FIELDS, ''), ['marks_type' => 'percentage']);
        }
    }

    public function removeEducation(int $index): void
    {
        unset($this->educations[$index]);
        $this->educations = array_values($this->educations);
        $this->resetValidation();
    }

    public function copyCurrentAddress(): void
    {
        $this->form['permanent_address'] = $this->form['current_address'];
    }

    protected function resetApplicationForm(): void
    {
        $this->reset('form', 'educations', 'photo', 'documents', 'formSection');
        $this->resetValidation();
    }

    protected function fillApplicationForm(AdmissionApplication $application): void
    {
        foreach (array_keys($this->form) as $key) {
            $value = $application->getAttribute($key);
            $this->form[$key] = $value instanceof \DateTimeInterface ? $value->format('Y-m-d') : (string) ($value ?? '');
        }
        $this->educations = $application->educations()->orderBy('id')->get()
            ->map(fn ($education) => collect(AdmissionApplicationEducation::FIELDS)->mapWithKeys(fn ($field) => [$field => (string) ($education->getAttribute($field) ?? '')])->all())
            ->all();
    }

    protected function applicationRules(User $owner, ?AdmissionApplication $application): array
    {
        $phone = ['regex:/^\+?[0-9]{7,15}$/'];
        $hasPhoto = $application?->photo_path !== null;

        return [
            'form.first_name' => ['required', 'string', 'max:100'],
            'form.middle_name' => ['nullable', 'string', 'max:100'],
            'form.last_name' => ['nullable', 'string', 'max:100'],
            'form.gender' => ['required', Rule::in(['male', 'female', 'other'])],
            'form.date_of_birth' => ['required', 'date', 'before:today', 'after:1900-01-01'],
            'form.blood_group' => ['nullable', Rule::in(['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'])],
            'form.category' => ['nullable', Rule::in(['general', 'obc', 'sc', 'st', 'ews', 'other'])],
            'form.religion' => ['nullable', 'string', 'max:60'],
            'form.nationality' => ['nullable', 'string', 'max:60'],
            'form.aadhar_number' => ['nullable', 'digits:12'],
            'form.email' => ['nullable', 'email', 'max:255'],
            'form.phone' => ['required', 'string', ...$phone],
            'form.father_name' => ['nullable', 'string', 'max:150'],
            'form.mother_name' => ['nullable', 'string', 'max:150'],
            'form.guardian_name' => ['required', 'string', 'max:150'],
            'form.guardian_relation' => ['required', 'string', 'max:50'],
            'form.guardian_phone' => ['required', 'string', ...$phone],
            'form.guardian_email' => ['nullable', 'email', 'max:255'],
            'form.guardian_occupation' => ['nullable', 'string', 'max:150'],
            'form.annual_income' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'form.academic_session_id' => ['required', 'integer', Rule::exists('academic_sessions', 'id')->where('user_id', $owner->id)],
            'form.course_id' => ['required', 'integer', Rule::exists('courses', 'id')->where('user_id', $owner->id)->where('status', true)->whereNull('deleted_at')],
            'form.academic_class_id' => ['nullable', 'integer', Rule::exists('academic_classes', 'id')->where('user_id', $owner->id)->where('course_id', (int) $this->form['course_id'])],
            'form.current_address' => ['required', 'string', 'max:1000'],
            'form.permanent_address' => ['required', 'string', 'max:1000'],
            'form.city' => ['required', 'string', 'max:100'],
            'form.district' => ['required', 'string', 'max:100'],
            'form.state' => ['required', 'string', 'max:100'],
            'form.country' => ['required', 'string', 'max:100'],
            'form.pincode' => ['required', 'string', 'regex:/^[A-Za-z0-9 -]{3,10}$/'],
            'educations' => ['array', 'max:6'],
            'educations.*.qualification' => ['required', 'string', 'max:100'],
            'educations.*.board_or_university' => ['required', 'string', 'max:150'],
            'educations.*.institution' => ['nullable', 'string', 'max:150'],
            'educations.*.passing_year' => ['required', 'integer', 'between:1950,'.now()->year],
            'educations.*.roll_number' => ['nullable', 'string', 'max:50'],
            'educations.*.marks_type' => ['required', Rule::in(AdmissionApplicationEducation::MARKS_TYPES)],
            'educations.*.marks' => ['required', 'string', 'max:20'],
            'photo' => [$hasPhoto ? 'nullable' : 'required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:1024', 'dimensions:max_width=5000,max_height=5000'],
            'documents' => ['array'],
            'documents.*' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'extensions:pdf,jpg,jpeg,png', 'max:2048'],
        ];
    }

    protected function applicationMessages(): array
    {
        return [
            'form.phone.regex' => 'Enter 7 to 15 digits, optionally starting with +.',
            'form.guardian_phone.regex' => 'Enter 7 to 15 digits, optionally starting with +.',
            'form.pincode.regex' => 'Enter a valid PIN or postal code.',
            'form.academic_class_id.exists' => 'Choose a class that belongs to the selected course.',
            'form.course_id.exists' => 'Choose an active course.',
        ];
    }

    protected function applicationAttributes(): array
    {
        $attributes = [];
        foreach (array_keys($this->form) as $field) {
            $attributes['form.'.$field] = str_replace(['_id', '_'], ['', ' '], $field);
        }

        return $attributes + [
            'form.aadhar_number' => 'Aadhaar number', 'form.date_of_birth' => 'date of birth',
            'educations.*.qualification' => 'qualification', 'educations.*.board_or_university' => 'board or university',
            'educations.*.passing_year' => 'passing year', 'educations.*.marks_type' => 'marks type',
            'educations.*.marks' => 'marks', 'educations.*.institution' => 'institution', 'educations.*.roll_number' => 'roll number',
            'photo' => 'student photo', 'documents.*' => 'document',
        ];
    }

    protected function validateApplication(User $owner, ?AdmissionApplication $application): array
    {
        foreach ($this->form as $key => $value) {
            if (is_string($value)) {
                $this->form[$key] = trim($value);
            }
        }
        $this->documents = array_intersect_key($this->documents, AdmissionApplication::DOCUMENT_TYPES);
        try {
            return $this->validate($this->applicationRules($owner, $application), $this->applicationMessages(), $this->applicationAttributes());
        } catch (ValidationException $exception) {
            $this->showFirstApplicationErrorSection(array_keys($exception->errors()));
            throw $exception;
        }
    }

    protected function showFirstApplicationErrorSection(array $fields): void
    {
        foreach (self::SECTION_FIELDS as $section => $names) {
            foreach ($names as $name) {
                if (in_array('form.'.$name, $fields, true)) {
                    $this->formSection = $section;

                    return;
                }
            }
        }
        foreach ($fields as $field) {
            if (str_starts_with($field, 'educations')) {
                $this->formSection = 'education';

                return;
            }
            if ($field === 'photo' || str_starts_with($field, 'documents')) {
                $this->formSection = 'documents';

                return;
            }
        }
    }

    /**
     * Store uploads and save the application, its education rows and documents in one transaction.
     */
    protected function persistApplication(User $owner, ?AdmissionApplication $existing, array $data, string $channel, bool $submit, ?int $enquiryId = null, ?int $changedBy = null): AdmissionApplication
    {
        $attributes = $this->blankToNull($data['form']);
        $educations = array_map(fn (array $row) => $this->blankToNull(array_intersect_key($row, array_flip(AdmissionApplicationEducation::FIELDS))), $data['educations'] ?? []);
        $newPaths = [];
        $oldPaths = [];
        try {
            if ($this->photo) {
                $encoded = (new ImageManager(Driver::class))->read($this->photo->getRealPath())->scaleDown(800, 800)->toWebp(85);
                $path = 'admissions/'.$owner->id.'/photos/'.Str::uuid().'.webp';
                if (! Storage::disk('local')->put($path, (string) $encoded)) {
                    throw new RuntimeException('The student photo could not be stored.');
                }
                $newPaths[] = $path;
                $attributes['photo_path'] = $path;
            }
            $storedDocuments = [];
            foreach ($this->documents as $type => $file) {
                if (! $file instanceof TemporaryUploadedFile) {
                    continue;
                }
                $path = $file->store('admissions/'.$owner->id.'/documents', 'local');
                if ($path === false) {
                    throw new RuntimeException('A document could not be stored.');
                }
                $newPaths[] = $path;
                $storedDocuments[$type] = ['file_path' => $path, 'original_name' => Str::limit($file->getClientOriginalName(), 250, '')];
            }

            $application = DB::transaction(function () use ($owner, $existing, $attributes, $educations, $storedDocuments, $channel, $submit, $enquiryId, $changedBy, &$oldPaths) {
                if ($existing) {
                    $application = $owner->admissionApplications()->lockForUpdate()->findOrFail($existing->id);
                    if (! in_array($application->status, AdmissionApplication::EDITABLE_STATUSES, true)) {
                        throw ValidationException::withMessages(['form.first_name' => 'This application can no longer be edited.']);
                    }
                    if (isset($attributes['photo_path']) && $application->photo_path) {
                        $oldPaths[] = $application->photo_path;
                    }
                    $fromStatus = $application->status;
                    if ($submit && $fromStatus === 'draft') {
                        $attributes += ['status' => 'submitted', 'submitted_at' => now()];
                    }
                    $application->update($attributes);
                    if ($fromStatus !== $application->status) {
                        $application->statusHistories()->create(['user_id' => $owner->id, 'from_status' => $fromStatus, 'to_status' => $application->status, 'changed_by' => $changedBy]);
                    }
                } else {
                    $enquiry = null;
                    if ($enquiryId !== null) {
                        $enquiry = $owner->admissionEnquiries()->lockForUpdate()->find($enquiryId);
                        if (! $enquiry || $enquiry->status === 'converted' || $enquiry->application()->withTrashed()->exists()) {
                            throw ValidationException::withMessages(['form.first_name' => 'This enquiry has already been converted.']);
                        }
                    }
                    $application = $owner->admissionApplications()->create([
                        ...$attributes,
                        'admission_enquiry_id' => $enquiry?->id,
                        'application_no' => DocumentNumber::next($owner->id, 'application', 'APP'),
                        'channel' => $channel,
                        'status' => $submit ? 'submitted' : 'draft',
                        'submitted_at' => $submit ? now() : null,
                    ]);
                    $application->statusHistories()->create(['user_id' => $owner->id, 'from_status' => null, 'to_status' => $application->status, 'changed_by' => $changedBy, 'remarks' => $channel === 'online' ? 'Submitted online.' : null]);
                    $enquiry?->update(['status' => 'converted', 'next_follow_up_on' => null]);
                }
                $application->educations()->delete();
                foreach ($educations as $education) {
                    $application->educations()->create([...$education, 'user_id' => $owner->id]);
                }
                foreach ($storedDocuments as $type => $document) {
                    $current = $application->documents()->where('document_type', $type)->first();
                    if ($current) {
                        $oldPaths[] = $current->file_path;
                        $current->update([...$document, 'verified' => false]);
                    } else {
                        $application->documents()->create([...$document, 'user_id' => $owner->id, 'document_type' => $type]);
                    }
                }

                return $application;
            });
        } catch (Throwable $exception) {
            foreach ($newPaths as $path) {
                Storage::disk('local')->delete($path);
            }
            if ($exception instanceof ValidationException) {
                $this->showFirstApplicationErrorSection(array_keys($exception->errors()));
            }
            throw $exception;
        }
        foreach ($oldPaths as $path) {
            if (! Storage::disk('local')->delete($path)) {
                report(new RuntimeException('An old admission file could not be removed: '.$path));
            }
        }

        return $application;
    }

    /** @return array<string, mixed> */
    protected function blankToNull(array $data): array
    {
        return array_map(fn ($value) => is_string($value) ? (trim($value) === '' ? null : trim($value)) : $value, $data);
    }

    /** @return array<int, string> */
    protected function classOptions(User $owner): array
    {
        if (! ctype_digit((string) $this->form['course_id'])) {
            return [];
        }

        return $owner->academicClasses()->where('course_id', (int) $this->form['course_id'])->orderBy('name')->pluck('name', 'id')->all();
    }
}
