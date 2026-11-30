@php
    $tabClass = fn (bool $active) => 'cursor-pointer rounded-t px-4 py-2 text-sm '.($active ? 'bg-gray-200 font-semibold' : 'hover:bg-gray-100');
    $sectionKeys = array_keys(\App\Livewire\StudentRegistrations::SECTIONS);
    $sectionIndex = array_search($formSection, $sectionKeys, true);
    $previousSection = $sectionIndex > 0 ? $sectionKeys[$sectionIndex - 1] : null;
    $nextSection = $sectionKeys[$sectionIndex + 1] ?? null;
    $genders = ['male' => 'Male', 'female' => 'Female', 'other' => 'Other'];
    $bloodGroups = array_combine(['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'], ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-']);
    $categories = ['general' => 'General', 'obc' => 'OBC', 'sc' => 'SC', 'st' => 'ST', 'ews' => 'EWS', 'other' => 'Other'];
    $marksTypes = ['percentage' => 'Percentage', 'cgpa' => 'CGPA', 'grade' => 'Grade'];
    $studentStatuses = collect(\App\Models\Student::STATUSES)->mapWithKeys(fn ($status) => [$status => \Illuminate\Support\Str::headline($status)])->all();
    $hasPhoto = (bool) ($editing?->photo_path ?? $application?->photo_path);
    $existingDocuments = $editing?->documents ?? $application?->documents ?? collect();
@endphp
<div class="flex w-full flex-col gap-6" data-admissions>
    <p class="text-gray-600">Register approved applicants as students, or add a student directly. Placement in class, batch and section can be changed later.</p>
    @if ($notice)
        <p role="status" class="rounded border border-gray-300 p-4 text-sm text-gray-600">{{ $notice }}</p>
    @endif
    @if ($actionError)
        <p role="alert" class="rounded border border-red-600 p-4 text-sm text-red-600">{{ $actionError }}</p>
    @endif
    <nav aria-label="Registration sections" class="flex flex-wrap gap-2 border-b border-gray-300">
        <button type="button" wire:click="showTab('pending')" @if ($tab === 'pending') aria-current="page" @endif class="{{ $tabClass($tab === 'pending') }}">Approved, awaiting registration</button>
        <button type="button" wire:click="showTab('students')" @if ($tab === 'students') aria-current="page" @endif class="{{ $tabClass($tab === 'students') }}">Students</button>
        <button type="button" wire:click="create" @if ($tab === 'form') aria-current="page" @endif class="{{ $tabClass($tab === 'form') }}">{{ $editingId ? 'Edit student' : ($applicationId ? 'Register applicant' : 'Add student') }}</button>
        <button type="button" wire:click="showTab('bin')" @if ($tab === 'bin') aria-current="page" @endif class="{{ $tabClass($tab === 'bin') }}">Bin</button>
    </nav>

    @if ($tab === 'form')
        <form wire:submit="save" novalidate class="flex flex-col gap-6 rounded border border-gray-300 p-4 sm:p-6">
            <div>
                <h2 class="text-xl font-semibold">{{ $editing ? 'Edit student '.$editing->admission_no : ($application ? 'Register '.$application->application_no : 'Add student') }}</h2>
                <p class="mt-2 text-sm text-gray-600">Fields marked * are required. The admission number is generated automatically.@if ($application) Details, photo and documents are copied from the application.@endif</p>
            </div>
            @if ($errors->any())
                <p role="alert" class="text-sm text-red-600">Please correct the highlighted fields. Errors may also appear in other sections.</p>
            @endif
            <nav aria-label="Student form sections" class="flex flex-wrap gap-2 border-b border-gray-300">
                @foreach (\App\Livewire\StudentRegistrations::SECTIONS as $section => $label)
                    <button type="button" wire:key="student-section-{{ $section }}" wire:click="showSection('{{ $section }}')" aria-pressed="{{ $formSection === $section ? 'true' : 'false' }}" class="cursor-pointer rounded-t px-3 py-2 text-sm {{ $formSection === $section ? 'bg-gray-200 font-semibold' : 'hover:bg-gray-100' }}">{{ $label }}</button>
                @endforeach
            </nav>

            <section @if ($formSection !== 'personal') hidden @endif aria-label="Personal details" class="grid gap-4 md:grid-cols-3">
                <x-field id="student-first-name" label="First name" model="form.first_name" required maxlength="100" />
                <x-field id="student-middle-name" label="Middle name" model="form.middle_name" maxlength="100" />
                <x-field id="student-last-name" label="Last name" model="form.last_name" maxlength="100" />
                <x-field id="student-gender" label="Gender" model="form.gender" :options="$genders" required />
                <x-field id="student-dob" label="Date of birth" model="form.date_of_birth" type="date" required />
                <x-field id="student-blood-group" label="Blood group" model="form.blood_group" :options="$bloodGroups" placeholder="Not known" />
                <x-field id="student-category" label="Category" model="form.category" :options="$categories" placeholder="Not specified" />
                <x-field id="student-religion" label="Religion" model="form.religion" maxlength="60" />
                <x-field id="student-nationality" label="Nationality" model="form.nationality" maxlength="60" />
                <x-field id="student-aadhar" label="Aadhaar number" model="form.aadhar_number" maxlength="12" inputmode="numeric" hint="12 digits. Stored encrypted." />
                <x-field id="student-email" label="Email" model="form.email" type="email" maxlength="255" />
                <x-field id="student-phone" label="Phone" model="form.phone" type="tel" required maxlength="16" />
                <x-field id="student-current-address" class="md:col-span-3" label="Current address" model="form.current_address" type="textarea" required maxlength="1000" />
                <x-field id="student-permanent-address" class="md:col-span-3" label="Permanent address" model="form.permanent_address" type="textarea" required maxlength="1000" />
                <x-field id="student-city" label="City / town" model="form.city" required maxlength="100" />
                <x-field id="student-district" label="District" model="form.district" required maxlength="100" />
                <x-field id="student-state" label="State" model="form.state" required maxlength="100" />
                <x-field id="student-country" label="Country" model="form.country" required maxlength="100" />
                <x-field id="student-pincode" label="PIN code" model="form.pincode" required maxlength="10" />
            </section>

            <section @if ($formSection !== 'guardians') hidden @endif aria-label="Guardians" class="flex flex-col gap-4">
                <p class="text-sm text-gray-600">Add up to four parents or guardians and choose the primary contact.</p>
                @foreach ($guardians as $i => $guardian)
                    <fieldset wire:key="student-guardian-{{ $i }}" class="grid gap-4 rounded border border-gray-300 p-4 md:grid-cols-3">
                        <legend class="px-1 text-sm font-semibold">Guardian {{ $i + 1 }}</legend>
                        <x-field id="student-guardian-{{ $i }}-relation" label="Relation" model="guardians.{{ $i }}.relation" required maxlength="50" />
                        <x-field id="student-guardian-{{ $i }}-name" label="Name" model="guardians.{{ $i }}.name" required maxlength="150" />
                        <x-field id="student-guardian-{{ $i }}-phone" label="Phone" model="guardians.{{ $i }}.phone" type="tel" maxlength="16" />
                        <x-field id="student-guardian-{{ $i }}-email" label="Email" model="guardians.{{ $i }}.email" type="email" maxlength="255" />
                        <x-field id="student-guardian-{{ $i }}-occupation" label="Occupation" model="guardians.{{ $i }}.occupation" maxlength="150" />
                        <x-field id="student-guardian-{{ $i }}-income" label="Annual income" model="guardians.{{ $i }}.annual_income" type="number" min="0" step="0.01" />
                        <div class="flex flex-wrap items-center gap-4 md:col-span-3">
                            <label class="inline-flex items-center gap-2 text-sm"><input type="radio" name="primary-guardian" value="{{ $i }}" wire:model="primaryGuardian" class="size-4 accent-gray-600"> Primary contact</label>
                            @if (count($guardians) > 1)
                                <button type="button" wire:click="removeGuardian({{ $i }})" class="cursor-pointer text-sm underline underline-offset-4">Remove guardian {{ $i + 1 }}</button>
                            @endif
                        </div>
                    </fieldset>
                @endforeach
                <p role="alert" class="text-xs text-red-600">@error('primaryGuardian'){{ $message }}@enderror @error('guardians'){{ $message }}@enderror</p>
                @if (count($guardians) < 4)
                    <div><button type="button" wire:click="addGuardian" class="cursor-pointer rounded border border-gray-300 p-2 text-sm hover:bg-gray-100">Add guardian</button></div>
                @endif
            </section>

            <section @if ($formSection !== 'placement') hidden @endif aria-label="Placement" class="grid gap-4 md:grid-cols-3">
                <x-field id="student-admission-date" label="Admission date" model="form.admission_date" type="date" required />
                <x-field id="student-session" label="Academic session" model="form.academic_session_id" :options="$sessions" required live />
                <x-field id="student-course" label="Course" model="form.course_id" :options="$courses" required live />
                <x-field id="student-class" label="Class" model="form.academic_class_id" :options="$placement['classes'] ?? []" required live :placeholder="$form['course_id'] ? 'Select class' : 'Select a course first'" />
                <x-field id="student-batch" label="Batch" model="form.academic_batch_id" :options="$placement['batches'] ?? []" live :placeholder="$form['academic_class_id'] && $form['academic_session_id'] ? 'Not assigned' : 'Select session and class first'" />
                <x-field id="student-section" label="Section" model="form.academic_section_id" :options="$placement['sections'] ?? []" :placeholder="$form['academic_batch_id'] ? 'Not assigned' : 'Select a batch first'" />
                <x-field id="student-semester" label="Semester" model="form.course_semester_id" :options="$placement['semesters'] ?? []" placeholder="Not applicable" />
                <x-field id="student-roll" label="Roll number" model="form.roll_number" maxlength="30" hint="Unique within the section." />
                <x-field id="student-status" label="Status" model="form.status" :options="$studentStatuses" required />
            </section>

            <section @if ($formSection !== 'education') hidden @endif aria-label="Previous education" class="flex flex-col gap-4">
                <p class="text-sm text-gray-600">Up to six previous qualifications. This section is optional.</p>
                @foreach ($educations as $i => $education)
                    <fieldset wire:key="student-education-{{ $i }}" class="grid gap-4 rounded border border-gray-300 p-4 md:grid-cols-4">
                        <legend class="px-1 text-sm font-semibold">Qualification {{ $i + 1 }}</legend>
                        <x-field id="student-edu-{{ $i }}-qualification" label="Qualification" model="educations.{{ $i }}.qualification" required maxlength="100" />
                        <x-field id="student-edu-{{ $i }}-board" label="Board / university" model="educations.{{ $i }}.board_or_university" required maxlength="150" />
                        <x-field id="student-edu-{{ $i }}-institution" label="Institution" model="educations.{{ $i }}.institution" maxlength="150" />
                        <x-field id="student-edu-{{ $i }}-year" label="Passing year" model="educations.{{ $i }}.passing_year" type="number" required min="1950" max="{{ now()->year }}" />
                        <x-field id="student-edu-{{ $i }}-roll" label="Roll number" model="educations.{{ $i }}.roll_number" maxlength="50" />
                        <x-field id="student-edu-{{ $i }}-marks-type" label="Marks type" model="educations.{{ $i }}.marks_type" :options="$marksTypes" required />
                        <x-field id="student-edu-{{ $i }}-marks" label="Marks" model="educations.{{ $i }}.marks" required maxlength="20" />
                        <div class="flex items-end pb-6">
                            <button type="button" wire:click="removeEducation({{ $i }})" class="cursor-pointer text-sm underline underline-offset-4">Remove qualification {{ $i + 1 }}</button>
                        </div>
                    </fieldset>
                @endforeach
                @if (count($educations) < 6)
                    <div><button type="button" wire:click="addEducation" class="cursor-pointer rounded border border-gray-300 p-2 text-sm hover:bg-gray-100">Add qualification</button></div>
                @endif
            </section>

            <section @if ($formSection !== 'medical') hidden @endif aria-label="Medical" class="grid gap-4 md:grid-cols-2">
                <x-field id="student-allergies" label="Allergies" model="medical.allergies" type="textarea" maxlength="2000" />
                <x-field id="student-conditions" label="Medical conditions" model="medical.conditions" type="textarea" maxlength="2000" />
                <x-field id="student-medications" class="md:col-span-2" label="Regular medications" model="medical.medications" type="textarea" maxlength="2000" />
                <x-field id="student-doctor-name" label="Doctor's name" model="medical.doctor_name" maxlength="150" />
                <x-field id="student-doctor-phone" label="Doctor's phone" model="medical.doctor_phone" type="tel" maxlength="16" />
                <x-field id="student-emergency-name" label="Emergency contact name" model="medical.emergency_contact_name" maxlength="150" />
                <x-field id="student-emergency-phone" label="Emergency contact phone" model="medical.emergency_contact_phone" type="tel" maxlength="16" />
            </section>

            <section @if ($formSection !== 'documents') hidden @endif aria-label="Documents and photo" class="grid gap-4 md:grid-cols-2">
                <div class="min-w-0 md:col-span-2">
                    <label id="student-photo-label" for="student-photo" class="mb-1 block text-sm text-gray-600">Student photo @if (! $hasPhoto)<span aria-hidden="true">*</span>@endif</label>
                    <div wire:ignore>
                        <input id="student-photo" type="file" wire:model="photo" data-filepond data-livewire-property="photo" data-label-id="student-photo-label" accept="image/jpeg,image/png,image/webp" aria-describedby="student-photo-hint student-photo-error" class="w-full rounded border border-gray-300 p-2 text-sm aria-invalid:border-red-600">
                        <p data-filepond-status role="alert" class="mt-1 text-xs text-red-600" hidden></p>
                    </div>
                    <p id="student-photo-hint" class="mt-1 text-xs text-gray-500">JPG, PNG or WebP, up to 1 MB.{{ $hasPhoto ? ' A photo is already available; upload only to replace it.' : '' }}</p>
                    <p id="student-photo-error" role="alert" class="mt-1 text-xs text-red-600">@error('photo'){{ $message }}@enderror</p>
                </div>
                @foreach (\App\Models\AdmissionApplication::DOCUMENT_TYPES as $type => $label)
                    @php $existing = $existingDocuments->firstWhere('document_type', $type); @endphp
                    <div wire:key="student-document-{{ $type }}" class="min-w-0">
                        <label id="student-doc-{{ $type }}-label" for="student-doc-{{ $type }}" class="mb-1 block text-sm text-gray-600">{{ $label }}</label>
                        <div wire:ignore>
                            <input id="student-doc-{{ $type }}" type="file" wire:model="documents.{{ $type }}" data-filepond data-livewire-property="documents.{{ $type }}" data-label-id="student-doc-{{ $type }}-label" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" aria-describedby="student-doc-{{ $type }}-error" class="w-full rounded border border-gray-300 p-2 text-sm aria-invalid:border-red-600">
                            <p data-filepond-status role="alert" class="mt-1 text-xs text-red-600" hidden></p>
                        </div>
                        <p id="student-doc-{{ $type }}-error" role="alert" class="mt-1 text-xs text-red-600">@error('documents.'.$type){{ $message }}@enderror</p>
                        @if ($existing)
                            <a href="{{ $editing ? route('admissions.files.student-document', $existing->id) : route('admissions.files.application-document', $existing->id) }}" class="text-sm underline underline-offset-4">Download current file ({{ $existing->original_name }})</a>
                        @endif
                    </div>
                @endforeach
                <p class="text-xs text-gray-500 md:col-span-2">PDF, JPG or PNG, up to 2 MB each. Uploading a new file replaces the existing one.</p>
            </section>

            <p wire:loading wire:target="photo,documents" role="status" class="text-sm text-gray-600">Uploading file...</p>
            <div class="flex flex-wrap items-center justify-end gap-4">
                <button type="button" wire:click="showTab('{{ $editingId ? 'students' : 'pending' }}')" class="cursor-pointer text-sm underline underline-offset-4">Cancel</button>
                @if ($previousSection)
                    <button type="button" wire:click="showSection('{{ $previousSection }}')" class="cursor-pointer rounded border border-gray-300 p-2 hover:bg-gray-100">Previous</button>
                @endif
                @if ($nextSection)
                    <button type="button" wire:click="showSection('{{ $nextSection }}')" class="cursor-pointer rounded border border-gray-300 bg-gray-100 p-2 hover:bg-gray-200">Next</button>
                @else
                    <button type="submit" wire:loading.attr="disabled" class="cursor-pointer rounded border border-gray-300 bg-gray-100 p-2 hover:bg-gray-200 disabled:opacity-50">{{ $editingId ? 'Save changes' : 'Register student' }}</button>
                @endif
            </div>
        </form>
    @endif

    @if ($tab === 'pending')
        <section class="flex min-w-0 flex-col gap-4 rounded border border-gray-300 p-4 sm:p-6" aria-labelledby="pending-heading">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <h2 id="pending-heading" class="text-xl font-semibold">Approved applications</h2>
                <div class="w-full sm:w-56">
                    <label for="pending-search" class="mb-1 block text-sm text-gray-600">Search name, phone or number</label>
                    <input id="pending-search" type="search" maxlength="100" wire:model.live.debounce.300ms="search" class="w-full rounded border border-gray-300 p-2">
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-gray-300 text-gray-600"><tr><th scope="col" class="p-3">Application</th><th scope="col" class="p-3">Student</th><th scope="col" class="p-3">Course</th><th scope="col" class="p-3">Session</th><th scope="col" class="p-3">Approved</th><th scope="col" class="p-3">Actions</th></tr></thead>
                    <tbody>
                        @forelse ($pending as $item)
                            <tr wire:key="pending-row-{{ $item->id }}" class="border-b border-gray-300">
                                <td class="p-3">{{ $item->application_no }}</td>
                                <td class="p-3">{{ $item->fullName() }}</td>
                                <td class="p-3">{{ $item->course?->course_name ?? '—' }}</td>
                                <td class="p-3">{{ $item->academicSession ? $item->academicSession->start_year.'-'.$item->academicSession->end_year : '—' }}</td>
                                <td class="p-3">{{ $item->reviewed_at?->format('d M Y') ?? '—' }}</td>
                                <td class="p-3"><button type="button" wire:click="register({{ $item->id }})" class="cursor-pointer underline underline-offset-4">Register</button></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="p-3 text-gray-600">No approved applications are waiting. Approve applications in Admission Approval, or use Add student.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $pending->links() }}
        </section>
    @endif

    @if (in_array($tab, ['students', 'bin'], true))
        <section class="flex min-w-0 flex-col gap-4 rounded border border-gray-300 p-4 sm:p-6" aria-labelledby="students-heading">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <h2 id="students-heading" class="text-xl font-semibold">{{ $tab === 'bin' ? 'Student bin' : 'Students' }}</h2>
                <div class="flex flex-wrap items-end gap-4">
                    <div class="w-full sm:w-56">
                        <label for="student-search" class="mb-1 block text-sm text-gray-600">Search name, number or roll</label>
                        <input id="student-search" type="search" maxlength="100" wire:model.live.debounce.300ms="search" class="w-full rounded border border-gray-300 p-2">
                    </div>
                    <div class="w-full sm:w-40">
                        <label for="student-session-filter" class="mb-1 block text-sm text-gray-600">Session</label>
                        <select id="student-session-filter" wire:model.live="sessionFilter" class="w-full rounded border border-gray-300 p-2">
                            <option value="">All</option>
                            @foreach ($sessions as $value => $text)<option value="{{ $value }}">{{ $text }}</option>@endforeach
                        </select>
                    </div>
                    <div class="w-full sm:w-56">
                        <label for="student-course-filter" class="mb-1 block text-sm text-gray-600">Course</label>
                        <select id="student-course-filter" wire:model.live="courseFilter" class="w-full rounded border border-gray-300 p-2">
                            <option value="">All</option>
                            @foreach ($courses as $value => $text)<option value="{{ $value }}">{{ $text }}</option>@endforeach
                        </select>
                    </div>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-gray-300 text-gray-600"><tr><th scope="col" class="p-3">Admission no.</th><th scope="col" class="p-3">Student ID</th><th scope="col" class="p-3">Name</th><th scope="col" class="p-3">Course / class</th><th scope="col" class="p-3">Section / roll</th><th scope="col" class="p-3">Status</th><th scope="col" class="p-3">Actions</th></tr></thead>
                    <tbody>
                        @forelse ($students as $student)
                            <tr wire:key="student-row-{{ $student->id }}" class="border-b border-gray-300">
                                <td class="p-3">{{ $student->admission_no }}</td>
                                <td class="p-3">{{ $student->student_code ?? '—' }}</td>
                                <td class="p-3">{{ $student->fullName() }}</td>
                                <td class="p-3">{{ $student->course?->course_name }} / {{ $student->academicClass?->name }}</td>
                                <td class="p-3">{{ $student->academicSection?->name ?? '—' }} / {{ $student->roll_number ?? '—' }}</td>
                                <td class="p-3">{{ \Illuminate\Support\Str::headline($student->status) }}</td>
                                <td class="p-3">
                                    <div class="flex flex-wrap gap-3">
                                        @if ($tab === 'bin')
                                            <button type="button" wire:click="restore({{ $student->id }})" class="cursor-pointer underline underline-offset-4">Restore</button>
                                            <button type="button" wire:click="permanentlyDelete({{ $student->id }})" wire:confirm="Permanently delete this student, their guardians, documents and ID history? This cannot be undone." class="cursor-pointer underline underline-offset-4">Delete permanently</button>
                                        @else
                                            <button type="button" wire:click="edit({{ $student->id }})" class="cursor-pointer underline underline-offset-4">Edit</button>
                                            <button type="button" wire:click="moveToBin({{ $student->id }})" wire:confirm="Move this student to the bin?" class="cursor-pointer underline underline-offset-4">Move to bin</button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="p-3 text-gray-600">No students found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $students->links() }}
        </section>
    @endif
</div>
