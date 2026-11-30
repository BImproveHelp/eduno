<?php

namespace App\Livewire;

use App\Livewire\Concerns\InteractsWithAdmissions;
use App\Models\AdmissionApplication;
use App\Models\AdmissionApplicationEducation;
use App\Models\Student;
use App\Models\User;
use App\Support\DocumentNumber;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use RuntimeException;
use Throwable;

class StudentRegistrations extends Component
{
    use InteractsWithAdmissions, WithFileUploads, WithPagination;

    public const SECTIONS = [
        'personal' => 'Personal', 'guardians' => 'Guardians', 'placement' => 'Placement',
        'education' => 'Previous education', 'medical' => 'Medical', 'documents' => 'Documents & photo',
    ];

    private const SECTION_FIELDS = [
        'personal' => ['first_name', 'middle_name', 'last_name', 'gender', 'date_of_birth', 'blood_group', 'category', 'religion', 'nationality', 'aadhar_number', 'email', 'phone', 'current_address', 'permanent_address', 'city', 'district', 'state', 'country', 'pincode'],
        'placement' => ['admission_date', 'academic_session_id', 'course_id', 'academic_class_id', 'academic_batch_id', 'academic_section_id', 'course_semester_id', 'roll_number', 'status'],
    ];

    private const MEDICAL_FIELDS = ['allergies', 'conditions', 'medications', 'doctor_name', 'doctor_phone', 'emergency_contact_name', 'emergency_contact_phone'];

    public string $tab = 'pending';

    public string $search = '';

    public string $sessionFilter = '';

    public string $courseFilter = '';

    #[Locked]
    public ?int $editingId = null;

    #[Locked]
    public ?int $applicationId = null;

    public string $formSection = 'personal';

    public array $form = [];

    public array $guardians = [];

    public int $primaryGuardian = 0;

    public array $educations = [];

    public array $medical = [];

    public $photo = null;

    public array $documents = [];

    public string $notice = '';

    public string $actionError = '';

    public function mount(): void
    {
        $this->resetStudentForm();
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'sessionFilter', 'courseFilter'], true)) {
            $this->resetPage();
        }
    }

    public function updatedFormCourseId(): void
    {
        $this->form['academic_class_id'] = $this->form['academic_batch_id'] = $this->form['academic_section_id'] = $this->form['course_semester_id'] = '';
    }

    public function updatedFormAcademicSessionId(): void
    {
        $this->form['academic_batch_id'] = $this->form['academic_section_id'] = '';
    }

    public function updatedFormAcademicClassId(): void
    {
        $this->form['academic_batch_id'] = $this->form['academic_section_id'] = '';
    }

    public function updatedFormAcademicBatchId(): void
    {
        $this->form['academic_section_id'] = '';
    }

    public function showTab(string $tab): void
    {
        abort_unless(in_array($tab, ['pending', 'students', 'bin'], true), 404);
        $this->resetStudentForm();
        $this->reset('editingId', 'applicationId', 'search', 'sessionFilter', 'courseFilter');
        $this->tab = $tab;
        $this->resetPage();
    }

    public function showSection(string $section): void
    {
        abort_unless(isset(self::SECTIONS[$section]), 404);
        $this->formSection = $section;
    }

    public function create(): void
    {
        $this->resetStudentForm();
        $this->reset('editingId', 'applicationId', 'notice', 'actionError');
        $this->tab = 'form';
    }

    public function register(int $applicationId): void
    {
        $application = $this->owner()->admissionApplications()->with('educations')->where('status', 'approved')->findOrFail($applicationId);
        $this->resetStudentForm();
        $this->reset('editingId', 'notice', 'actionError');
        $this->applicationId = $application->id;
        foreach (AdmissionApplication::PERSON_FIELDS as $field) {
            $value = $application->getAttribute($field);
            $this->form[$field] = $value instanceof \DateTimeInterface ? $value->format('Y-m-d') : (string) ($value ?? '');
        }
        $this->form['academic_session_id'] = (string) $application->academic_session_id;
        $this->form['course_id'] = (string) $application->course_id;
        $this->form['academic_class_id'] = (string) ($application->academic_class_id ?? '');
        $this->guardians = [];
        $guardianRelation = Str::lower(trim((string) $application->guardian_relation));
        foreach (['father' => $application->father_name, 'mother' => $application->mother_name] as $relation => $name) {
            if ($name && ! ($guardianRelation === $relation && Str::lower($name) === Str::lower($application->guardian_name))) {
                $this->guardians[] = $this->guardianRow(['relation' => Str::headline($relation), 'name' => $name]);
            }
        }
        $this->guardians[] = $this->guardianRow([
            'relation' => $application->guardian_relation, 'name' => $application->guardian_name, 'phone' => $application->guardian_phone,
            'email' => (string) $application->guardian_email, 'occupation' => (string) $application->guardian_occupation,
            'annual_income' => (string) ($application->annual_income ?? ''),
        ]);
        $this->primaryGuardian = count($this->guardians) - 1;
        $this->educations = $application->educations->map(fn ($education) => collect(AdmissionApplicationEducation::FIELDS)
            ->mapWithKeys(fn ($field) => [$field => (string) ($education->getAttribute($field) ?? '')])->all())->all();
        $this->tab = 'form';
    }

    public function edit(int $id): void
    {
        $student = $this->owner()->students()->with(['guardians', 'educations', 'medicalRecord'])->findOrFail($id);
        $this->resetStudentForm();
        $this->reset('applicationId', 'notice', 'actionError');
        $this->editingId = $student->id;
        foreach (array_keys($this->form) as $field) {
            $value = $student->getAttribute($field);
            $this->form[$field] = $value instanceof \DateTimeInterface ? $value->format('Y-m-d') : (string) ($value ?? '');
        }
        $this->guardians = $student->guardians->sortBy('id')->values()->map(fn ($guardian) => $this->guardianRow([
            'relation' => $guardian->relation, 'name' => $guardian->name, 'phone' => (string) $guardian->phone,
            'email' => (string) $guardian->email, 'occupation' => (string) $guardian->occupation,
            'annual_income' => (string) ($guardian->annual_income ?? ''),
        ]))->all() ?: [$this->guardianRow()];
        $this->primaryGuardian = max(0, (int) $student->guardians->sortBy('id')->values()->search(fn ($guardian) => $guardian->is_primary));
        $this->educations = $student->educations->sortBy('id')->map(fn ($education) => collect(AdmissionApplicationEducation::FIELDS)
            ->mapWithKeys(fn ($field) => [$field => (string) ($education->getAttribute($field) ?? '')])->all())->values()->all();
        foreach (self::MEDICAL_FIELDS as $field) {
            $this->medical[$field] = (string) ($student->medicalRecord?->getAttribute($field) ?? '');
        }
        $this->tab = 'form';
    }

    public function addGuardian(): void
    {
        if (count($this->guardians) < 4) {
            $this->guardians[] = $this->guardianRow();
        }
    }

    public function removeGuardian(int $index): void
    {
        if (count($this->guardians) <= 1) {
            return;
        }
        unset($this->guardians[$index]);
        $this->guardians = array_values($this->guardians);
        $this->primaryGuardian = min($this->primaryGuardian === $index ? 0 : ($this->primaryGuardian > $index ? $this->primaryGuardian - 1 : $this->primaryGuardian), count($this->guardians) - 1);
        $this->resetValidation();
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

    public function save(): void
    {
        $owner = $this->owner();
        $student = $this->editingId === null ? null : $owner->students()->findOrFail($this->editingId);
        $application = $this->applicationId === null ? null : $owner->admissionApplications()->with('documents')->findOrFail($this->applicationId);
        $this->reset('notice', 'actionError');
        foreach ($this->form as $key => $value) {
            $this->form[$key] = trim((string) $value);
        }
        $this->documents = array_intersect_key($this->documents, AdmissionApplication::DOCUMENT_TYPES);
        try {
            $data = $this->validate($this->rules($owner, $student, $application), $this->messages(), $this->validationAttributes());
        } catch (ValidationException $exception) {
            $this->showFirstErrorSection(array_keys($exception->errors()));
            throw $exception;
        }

        $newPaths = [];
        $oldPaths = [];
        try {
            $attributes = $this->blank($data['form']);
            $folder = 'students/'.$owner->id;
            if ($this->photo instanceof TemporaryUploadedFile) {
                $encoded = (new ImageManager(Driver::class))->read($this->photo->getRealPath())->scaleDown(800, 800)->toWebp(85);
                $path = $folder.'/photos/'.Str::uuid().'.webp';
                if (! Storage::disk('local')->put($path, (string) $encoded)) {
                    throw new RuntimeException('The student photo could not be stored.');
                }
                $newPaths[] = $attributes['photo_path'] = $path;
            } elseif ($application?->photo_path && Storage::disk('local')->exists($application->photo_path)) {
                $path = $folder.'/photos/'.Str::uuid().'.'.pathinfo($application->photo_path, PATHINFO_EXTENSION);
                if (! Storage::disk('local')->copy($application->photo_path, $path)) {
                    throw new RuntimeException('The application photo could not be copied.');
                }
                $newPaths[] = $attributes['photo_path'] = $path;
            }
            $storedDocuments = [];
            foreach ($this->documents as $type => $file) {
                if ($file instanceof TemporaryUploadedFile) {
                    $path = $file->store($folder.'/documents', 'local');
                    if ($path === false) {
                        throw new RuntimeException('A document could not be stored.');
                    }
                    $newPaths[] = $path;
                    $storedDocuments[$type] = ['file_path' => $path, 'original_name' => Str::limit($file->getClientOriginalName(), 250, ''), 'verified' => false];
                }
            }
            foreach ($application?->documents ?? [] as $document) {
                if (isset($storedDocuments[$document->document_type]) || ! Storage::disk('local')->exists($document->file_path)) {
                    continue;
                }
                $path = $folder.'/documents/'.Str::uuid().'.'.pathinfo($document->file_path, PATHINFO_EXTENSION);
                if (! Storage::disk('local')->copy($document->file_path, $path)) {
                    throw new RuntimeException('An application document could not be copied.');
                }
                $newPaths[] = $path;
                $storedDocuments[$document->document_type] = ['file_path' => $path, 'original_name' => $document->original_name, 'verified' => $document->verified];
            }

            $saved = DB::transaction(function () use ($owner, $student, $application, $attributes, $data, $storedDocuments, &$oldPaths) {
                if ($student) {
                    $record = $owner->students()->lockForUpdate()->findOrFail($student->id);
                    if (isset($attributes['photo_path']) && $record->photo_path) {
                        $oldPaths[] = $record->photo_path;
                    }
                    $record->update($attributes);
                } else {
                    if ($application) {
                        $application = $owner->admissionApplications()->lockForUpdate()->findOrFail($application->id);
                        if ($application->status !== 'approved' || $owner->students()->withTrashed()->where('admission_application_id', $application->id)->exists()) {
                            throw ValidationException::withMessages(['form.first_name' => 'This application has already been registered or is no longer approved.']);
                        }
                    }
                    $record = $owner->students()->create([
                        ...$attributes,
                        'admission_application_id' => $application?->id,
                        'admission_no' => DocumentNumber::next($owner->id, 'admission', 'ADM'),
                    ]);
                    if ($application) {
                        $application->forceFill(['status' => 'registered'])->save();
                        $application->statusHistories()->create([
                            'user_id' => $owner->id, 'from_status' => 'approved', 'to_status' => 'registered',
                            'remarks' => 'Registered as '.$record->admission_no.'.', 'changed_by' => $owner->id,
                        ]);
                    }
                }
                $record->guardians()->delete();
                foreach ($data['guardians'] as $index => $guardian) {
                    $record->guardians()->create([...$this->blank($guardian), 'user_id' => $owner->id, 'is_primary' => $index === (int) $data['primaryGuardian']]);
                }
                $record->educations()->delete();
                foreach ($data['educations'] ?? [] as $education) {
                    $record->educations()->create([...$this->blank(array_intersect_key($education, array_flip(AdmissionApplicationEducation::FIELDS))), 'user_id' => $owner->id]);
                }
                $medical = $this->blank($data['medical']);
                if (array_filter($medical, fn ($value) => $value !== null)) {
                    $record->medicalRecord()->updateOrCreate([], [...$medical, 'user_id' => $owner->id]);
                } else {
                    $record->medicalRecord()->delete();
                }
                foreach ($storedDocuments as $type => $document) {
                    $current = $record->documents()->where('document_type', $type)->first();
                    if ($current) {
                        $oldPaths[] = $current->file_path;
                        $current->update($document);
                    } else {
                        $record->documents()->create([...$document, 'user_id' => $owner->id, 'document_type' => $type]);
                    }
                }

                return $record;
            });
        } catch (Throwable $exception) {
            foreach ($newPaths as $path) {
                Storage::disk('local')->delete($path);
            }
            if ($exception instanceof ValidationException) {
                $this->showFirstErrorSection(array_keys($exception->errors()));
            }
            throw $exception;
        }
        $this->deleteFiles($oldPaths);
        $this->resetStudentForm();
        $this->reset('editingId', 'applicationId');
        $this->tab = 'students';
        $this->notice = $student ? 'Student '.$saved->admission_no.' updated.' : 'Student registered with admission number '.$saved->admission_no.'.';
    }

    public function moveToBin(int $id): void
    {
        $this->owner()->students()->findOrFail($id)->delete();
        $this->reset('actionError');
        $this->notice = 'Student moved to the bin.';
    }

    public function restore(int $id): void
    {
        $this->owner()->students()->onlyTrashed()->findOrFail($id)->restore();
        $this->reset('actionError');
        $this->notice = 'Student restored.';
    }

    public function permanentlyDelete(int $id): void
    {
        $owner = $this->owner();
        $paths = DB::transaction(function () use ($owner, $id) {
            $student = $owner->students()->onlyTrashed()->lockForUpdate()->findOrFail($id);
            $paths = $student->documents()->pluck('file_path')->push($student->photo_path)->filter()->all();
            $application = $student->application;
            $student->forceDelete();
            if ($application && $application->status === 'registered') {
                $application->forceFill(['status' => 'approved'])->save();
                $application->statusHistories()->create([
                    'user_id' => $owner->id, 'from_status' => 'registered', 'to_status' => 'approved',
                    'remarks' => 'Student record '.$student->admission_no.' was permanently deleted.', 'changed_by' => $owner->id,
                ]);
            }

            return $paths;
        });
        $this->deleteFiles($paths);
        $this->reset('actionError');
        $this->notice = 'Student permanently deleted.';
    }

    protected function rules(User $owner, ?Student $student, ?AdmissionApplication $application): array
    {
        $phone = ['regex:/^\+?[0-9]{7,15}$/'];
        $scoped = fn (string $table) => Rule::exists($table, 'id')->where('user_id', $owner->id);
        $hasPhoto = $student?->photo_path !== null || $application?->photo_path !== null;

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
            'form.current_address' => ['required', 'string', 'max:1000'],
            'form.permanent_address' => ['required', 'string', 'max:1000'],
            'form.city' => ['required', 'string', 'max:100'],
            'form.district' => ['required', 'string', 'max:100'],
            'form.state' => ['required', 'string', 'max:100'],
            'form.country' => ['required', 'string', 'max:100'],
            'form.pincode' => ['required', 'string', 'regex:/^[A-Za-z0-9 -]{3,10}$/'],
            'form.admission_date' => ['required', 'date', 'before_or_equal:today'],
            'form.academic_session_id' => ['required', 'integer', $scoped('academic_sessions')],
            'form.course_id' => ['required', 'integer', $scoped('courses')->whereNull('deleted_at')],
            'form.academic_class_id' => ['required', 'integer', $scoped('academic_classes')->where('course_id', (int) $this->form['course_id'])],
            'form.academic_batch_id' => ['nullable', 'integer', $scoped('academic_batches')->where('academic_class_id', (int) $this->form['academic_class_id'])->where('academic_session_id', (int) $this->form['academic_session_id'])],
            'form.academic_section_id' => ['nullable', 'required_with:form.roll_number', 'integer', $scoped('academic_sections')->where('academic_batch_id', (int) $this->form['academic_batch_id'])],
            'form.course_semester_id' => ['nullable', 'integer', $scoped('course_semesters')->where('course_id', (int) $this->form['course_id'])],
            'form.roll_number' => ['nullable', 'string', 'max:30', Rule::unique('students', 'roll_number')->where('user_id', $owner->id)
                ->where('academic_section_id', (int) $this->form['academic_section_id'])->ignore($student?->id)],
            'form.status' => ['required', Rule::in(Student::STATUSES)],
            'guardians' => ['required', 'array', 'min:1', 'max:4'],
            'guardians.*.relation' => ['required', 'string', 'max:50'],
            'guardians.*.name' => ['required', 'string', 'max:150'],
            'guardians.*.phone' => ['nullable', 'string', ...$phone],
            'guardians.*.email' => ['nullable', 'email', 'max:255'],
            'guardians.*.occupation' => ['nullable', 'string', 'max:150'],
            'guardians.*.annual_income' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'primaryGuardian' => ['required', 'integer', 'min:0', 'max:'.max(0, count($this->guardians) - 1)],
            'educations' => ['array', 'max:6'],
            'educations.*.qualification' => ['required', 'string', 'max:100'],
            'educations.*.board_or_university' => ['required', 'string', 'max:150'],
            'educations.*.institution' => ['nullable', 'string', 'max:150'],
            'educations.*.passing_year' => ['required', 'integer', 'between:1950,'.now()->year],
            'educations.*.roll_number' => ['nullable', 'string', 'max:50'],
            'educations.*.marks_type' => ['required', Rule::in(AdmissionApplicationEducation::MARKS_TYPES)],
            'educations.*.marks' => ['required', 'string', 'max:20'],
            'medical' => ['array'],
            'medical.allergies' => ['nullable', 'string', 'max:2000'],
            'medical.conditions' => ['nullable', 'string', 'max:2000'],
            'medical.medications' => ['nullable', 'string', 'max:2000'],
            'medical.doctor_name' => ['nullable', 'string', 'max:150'],
            'medical.doctor_phone' => ['nullable', 'string', ...$phone],
            'medical.emergency_contact_name' => ['nullable', 'string', 'max:150'],
            'medical.emergency_contact_phone' => ['nullable', 'string', ...$phone],
            'photo' => [$hasPhoto ? 'nullable' : 'required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:1024', 'dimensions:max_width=5000,max_height=5000'],
            'documents' => ['array'],
            'documents.*' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'extensions:pdf,jpg,jpeg,png', 'max:2048'],
        ];
    }

    protected function messages(): array
    {
        return [
            'form.phone.regex' => 'Enter 7 to 15 digits, optionally starting with +.',
            'form.pincode.regex' => 'Enter a valid PIN or postal code.',
            'form.academic_class_id.exists' => 'Choose a class that belongs to the selected course.',
            'form.academic_batch_id.exists' => 'Choose a batch of the selected class and session.',
            'form.academic_section_id.exists' => 'Choose a section of the selected batch.',
            'form.academic_section_id.required_with' => 'Choose a section before assigning a roll number.',
            'form.roll_number.unique' => 'This roll number is already used in the selected section.',
            'guardians.*.phone.regex' => 'Enter 7 to 15 digits, optionally starting with +.',
            'medical.doctor_phone.regex' => 'Enter 7 to 15 digits, optionally starting with +.',
            'medical.emergency_contact_phone.regex' => 'Enter 7 to 15 digits, optionally starting with +.',
        ];
    }

    protected function validationAttributes(): array
    {
        $attributes = [];
        foreach (array_keys($this->form) as $field) {
            $attributes['form.'.$field] = str_replace(['academic_', '_id', '_'], ['', '', ' '], $field);
        }

        return $attributes + [
            'form.aadhar_number' => 'Aadhaar number', 'guardians.*.relation' => 'relation', 'guardians.*.name' => 'name',
            'guardians.*.phone' => 'phone', 'guardians.*.email' => 'email', 'guardians.*.annual_income' => 'annual income',
            'educations.*.qualification' => 'qualification', 'educations.*.board_or_university' => 'board or university',
            'educations.*.passing_year' => 'passing year', 'educations.*.marks_type' => 'marks type', 'educations.*.marks' => 'marks',
            'photo' => 'student photo', 'documents.*' => 'document',
        ];
    }

    protected function showFirstErrorSection(array $fields): void
    {
        foreach (self::SECTION_FIELDS as $section => $names) {
            foreach ($names as $name) {
                if (in_array('form.'.$name, $fields, true)) {
                    $this->formSection = $section;

                    return;
                }
            }
        }
        $map = ['guardians' => 'guardians', 'primaryGuardian' => 'guardians', 'educations' => 'education', 'medical' => 'medical', 'photo' => 'documents', 'documents' => 'documents'];
        foreach ($fields as $field) {
            if (isset($map[$root = Str::before($field, '.')])) {
                $this->formSection = $map[$root];

                return;
            }
        }
    }

    protected function resetStudentForm(): void
    {
        $this->form = array_fill_keys([...AdmissionApplication::PERSON_FIELDS, ...self::SECTION_FIELDS['placement']], '');
        $this->form['nationality'] = 'Indian';
        $this->form['country'] = 'India';
        $this->form['status'] = 'active';
        $this->form['admission_date'] = now()->toDateString();
        $this->guardians = [$this->guardianRow()];
        $this->primaryGuardian = 0;
        $this->educations = [];
        $this->medical = array_fill_keys(self::MEDICAL_FIELDS, '');
        $this->reset('photo', 'documents', 'formSection');
        $this->resetValidation();
    }

    protected function guardianRow(array $values = []): array
    {
        return array_merge(['relation' => '', 'name' => '', 'phone' => '', 'email' => '', 'occupation' => '', 'annual_income' => ''], array_map(fn ($value) => (string) ($value ?? ''), $values));
    }

    protected function blank(array $data): array
    {
        return array_map(fn ($value) => is_string($value) && trim($value) === '' ? null : (is_string($value) ? trim($value) : $value), $data);
    }

    protected function deleteFiles(array $paths): void
    {
        foreach ($paths as $path) {
            if (! Storage::disk('local')->delete($path)) {
                report(new RuntimeException('A student file could not be removed: '.$path));
            }
        }
    }

    /** @return array<string, array<int|string, string>> */
    protected function placementOptions(User $owner): array
    {
        $course = ctype_digit($this->form['course_id']) ? (int) $this->form['course_id'] : 0;
        $class = ctype_digit($this->form['academic_class_id']) ? (int) $this->form['academic_class_id'] : 0;
        $session = ctype_digit($this->form['academic_session_id']) ? (int) $this->form['academic_session_id'] : 0;
        $batch = ctype_digit($this->form['academic_batch_id']) ? (int) $this->form['academic_batch_id'] : 0;

        return [
            'classes' => $course ? $owner->academicClasses()->where('course_id', $course)->orderBy('name')->pluck('name', 'id')->all() : [],
            'semesters' => $course ? $owner->courseSemesters()->where('course_id', $course)->orderBy('number')->get(['id', 'number', 'name'])
                ->mapWithKeys(fn ($semester) => [$semester->id => $semester->name ?: 'Semester '.$semester->number])->all() : [],
            'batches' => $class && $session ? $owner->academicBatches()->where('academic_class_id', $class)->where('academic_session_id', $session)->orderBy('name')->pluck('name', 'id')->all() : [],
            'sections' => $batch ? $owner->academicSections()->where('academic_batch_id', $batch)->orderBy('name')->pluck('name', 'id')->all() : [],
        ];
    }

    public function render()
    {
        $owner = $this->owner();
        $search = trim($this->search);
        $searchNames = fn ($query, array $columns) => $query->where(function ($query) use ($columns, $search) {
            foreach ($columns as $column) {
                $query->orWhereLike($column, '%'.$search.'%');
            }
        });
        $courses = $this->courseOptions($owner);
        $editing = $this->editingId === null ? null : $owner->students()->with('documents')->findOrFail($this->editingId);
        if ($editing && ! isset($courses[$editing->course_id])) {
            $course = $editing->course()->first(['id', 'course_name', 'course_code']);
            $courses[$course->id] = $course->course_name.' ('.$course->course_code.')';
        }

        return view('livewire.admissions.registrations', [
            'pending' => $this->tab === 'pending' ? $owner->admissionApplications()->where('status', 'approved')
                ->with(['course:id,course_name', 'academicSession:id,start_year,end_year'])
                ->when($search !== '', fn ($query) => $searchNames($query, ['application_no', 'first_name', 'last_name', 'phone']))
                ->orderBy('reviewed_at')->orderBy('id')->paginate(10) : null,
            'students' => in_array($this->tab, ['students', 'bin'], true) ? $owner->students()
                ->with(['course:id,course_name', 'academicClass:id,name', 'academicSection:id,name'])
                ->when($this->tab === 'bin', fn ($query) => $query->onlyTrashed())
                ->when(ctype_digit($this->sessionFilter), fn ($query) => $query->where('academic_session_id', (int) $this->sessionFilter))
                ->when(ctype_digit($this->courseFilter), fn ($query) => $query->where('course_id', (int) $this->courseFilter))
                ->when($search !== '', fn ($query) => $searchNames($query, ['admission_no', 'student_code', 'first_name', 'last_name', 'phone', 'roll_number']))
                ->latest('id')->paginate(10) : null,
            'sessions' => $this->sessionOptions($owner),
            'courses' => $courses,
            'placement' => $this->tab === 'form' ? $this->placementOptions($owner) : [],
            'editing' => $editing,
            'application' => $this->applicationId === null ? null : $owner->admissionApplications()->with('documents')->find($this->applicationId),
        ]);
    }
}
