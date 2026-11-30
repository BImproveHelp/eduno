@php
    /** @var bool $public */
    $sections = $this->applicationSections();
    $keys = array_keys($sections);
    $index = array_search($formSection, $keys, true);
    $previousSection = $index !== false && $index > 0 ? $keys[$index - 1] : null;
    $nextSection = $index !== false ? ($keys[$index + 1] ?? null) : null;
    $genders = ['male' => 'Male', 'female' => 'Female', 'other' => 'Other'];
    $bloodGroups = array_combine(['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'], ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-']);
    $categories = ['general' => 'General', 'obc' => 'OBC', 'sc' => 'SC', 'st' => 'ST', 'ews' => 'EWS', 'other' => 'Other'];
    $marksTypes = ['percentage' => 'Percentage', 'cgpa' => 'CGPA', 'grade' => 'Grade'];
    $existingDocuments = $existingDocuments ?? collect();
    $prefix = $public ? 'apply' : 'application';
@endphp
<form wire:submit="save" novalidate class="flex flex-col gap-6 rounded border border-gray-300 p-4 sm:p-6">
    <div>
        <h2 class="text-xl font-semibold">{{ $heading }}</h2>
        <p class="mt-2 text-sm text-gray-600">Fields marked * are required. Use Next and Previous to move between sections; nothing is lost.</p>
    </div>
    @if ($errors->any())
        <p role="alert" class="text-sm text-red-600">Please correct the highlighted fields. Errors may also appear in other sections.</p>
    @endif
    <nav aria-label="Application form sections" class="flex flex-wrap gap-2 border-b border-gray-300">
        @foreach ($sections as $section => $label)
            <button type="button" wire:key="{{ $prefix }}-section-{{ $section }}" wire:click="showSection('{{ $section }}')" aria-pressed="{{ $formSection === $section ? 'true' : 'false' }}" class="cursor-pointer rounded-t px-3 py-2 text-sm {{ $formSection === $section ? 'bg-gray-200 font-semibold' : 'hover:bg-gray-100' }}">{{ $label }}</button>
        @endforeach
    </nav>

    <section @if ($formSection !== 'personal') hidden @endif aria-label="Personal details" class="grid gap-4 md:grid-cols-3">
        <x-field id="{{ $prefix }}-first-name" label="First name" model="form.first_name" required maxlength="100" />
        <x-field id="{{ $prefix }}-middle-name" label="Middle name" model="form.middle_name" maxlength="100" />
        <x-field id="{{ $prefix }}-last-name" label="Last name" model="form.last_name" maxlength="100" />
        <x-field id="{{ $prefix }}-gender" label="Gender" model="form.gender" :options="$genders" required />
        <x-field id="{{ $prefix }}-dob" label="Date of birth" model="form.date_of_birth" type="date" required />
        <x-field id="{{ $prefix }}-blood-group" label="Blood group" model="form.blood_group" :options="$bloodGroups" placeholder="Not known" />
        <x-field id="{{ $prefix }}-category" label="Category" model="form.category" :options="$categories" placeholder="Not specified" />
        <x-field id="{{ $prefix }}-religion" label="Religion" model="form.religion" maxlength="60" />
        <x-field id="{{ $prefix }}-nationality" label="Nationality" model="form.nationality" maxlength="60" />
        <x-field id="{{ $prefix }}-aadhar" label="Aadhaar number" model="form.aadhar_number" maxlength="12" inputmode="numeric" hint="12 digits. Stored encrypted." />
        <x-field id="{{ $prefix }}-email" label="Email" model="form.email" type="email" maxlength="255" />
        <x-field id="{{ $prefix }}-phone" label="Phone" model="form.phone" type="tel" required maxlength="16" />
    </section>

    <section @if ($formSection !== 'guardian') hidden @endif aria-label="Guardian details" class="grid gap-4 md:grid-cols-2">
        <x-field id="{{ $prefix }}-father" label="Father's name" model="form.father_name" maxlength="150" />
        <x-field id="{{ $prefix }}-mother" label="Mother's name" model="form.mother_name" maxlength="150" />
        <x-field id="{{ $prefix }}-guardian-name" label="Guardian name" model="form.guardian_name" required maxlength="150" />
        <x-field id="{{ $prefix }}-guardian-relation" label="Relation to student" model="form.guardian_relation" required maxlength="50" hint="For example Father, Mother, Uncle." />
        <x-field id="{{ $prefix }}-guardian-phone" label="Guardian phone" model="form.guardian_phone" type="tel" required maxlength="16" />
        <x-field id="{{ $prefix }}-guardian-email" label="Guardian email" model="form.guardian_email" type="email" maxlength="255" />
        <x-field id="{{ $prefix }}-guardian-occupation" label="Occupation" model="form.guardian_occupation" maxlength="150" />
        <x-field id="{{ $prefix }}-income" label="Annual income" model="form.annual_income" type="number" min="0" step="0.01" />
    </section>

    <section @if ($formSection !== 'academic') hidden @endif aria-label="Academic choice" class="grid gap-4 md:grid-cols-3">
        <x-field id="{{ $prefix }}-session" label="Academic session" model="form.academic_session_id" :options="$sessions" required />
        <x-field id="{{ $prefix }}-course" label="Course" model="form.course_id" :options="$courses" required live />
        <x-field id="{{ $prefix }}-class" label="Preferred class" model="form.academic_class_id" :options="$classes" :placeholder="$form['course_id'] ? 'No preference' : 'Select a course first'" />
    </section>

    <section @if ($formSection !== 'education') hidden @endif aria-label="Previous education" class="flex flex-col gap-4">
        <p class="text-sm text-gray-600">Add up to six previous qualifications, most recent first. This section is optional.</p>
        @foreach ($educations as $i => $education)
            <fieldset wire:key="{{ $prefix }}-education-{{ $i }}" class="grid gap-4 rounded border border-gray-300 p-4 md:grid-cols-4">
                <legend class="px-1 text-sm font-semibold">Qualification {{ $i + 1 }}</legend>
                <x-field id="{{ $prefix }}-edu-{{ $i }}-qualification" label="Qualification" model="educations.{{ $i }}.qualification" required maxlength="100" hint="For example 10th, 12th, Diploma." />
                <x-field id="{{ $prefix }}-edu-{{ $i }}-board" label="Board / university" model="educations.{{ $i }}.board_or_university" required maxlength="150" />
                <x-field id="{{ $prefix }}-edu-{{ $i }}-institution" label="Institution" model="educations.{{ $i }}.institution" maxlength="150" />
                <x-field id="{{ $prefix }}-edu-{{ $i }}-year" label="Passing year" model="educations.{{ $i }}.passing_year" type="number" required min="1950" max="{{ now()->year }}" />
                <x-field id="{{ $prefix }}-edu-{{ $i }}-roll" label="Roll number" model="educations.{{ $i }}.roll_number" maxlength="50" />
                <x-field id="{{ $prefix }}-edu-{{ $i }}-marks-type" label="Marks type" model="educations.{{ $i }}.marks_type" :options="$marksTypes" required />
                <x-field id="{{ $prefix }}-edu-{{ $i }}-marks" label="Marks" model="educations.{{ $i }}.marks" required maxlength="20" />
                <div class="flex items-end pb-6">
                    <button type="button" wire:click="removeEducation({{ $i }})" class="cursor-pointer text-sm underline underline-offset-4">Remove qualification {{ $i + 1 }}</button>
                </div>
            </fieldset>
        @endforeach
        @if (count($educations) < 6)
            <div><button type="button" wire:click="addEducation" class="cursor-pointer rounded border border-gray-300 p-2 text-sm hover:bg-gray-100">Add qualification</button></div>
        @endif
    </section>

    <section @if ($formSection !== 'address') hidden @endif aria-label="Address" class="grid gap-4 md:grid-cols-2">
        <x-field id="{{ $prefix }}-current-address" label="Current address" model="form.current_address" type="textarea" required maxlength="1000" />
        <div>
            <x-field id="{{ $prefix }}-permanent-address" label="Permanent address" model="form.permanent_address" type="textarea" required maxlength="1000" />
            <button type="button" wire:click="copyCurrentAddress" class="cursor-pointer text-xs underline underline-offset-4">Same as current address</button>
        </div>
        <x-field id="{{ $prefix }}-city" label="City / town" model="form.city" required maxlength="100" />
        <x-field id="{{ $prefix }}-district" label="District" model="form.district" required maxlength="100" />
        <x-field id="{{ $prefix }}-state" label="State" model="form.state" required maxlength="100" />
        <x-field id="{{ $prefix }}-country" label="Country" model="form.country" required maxlength="100" />
        <x-field id="{{ $prefix }}-pincode" label="PIN code" model="form.pincode" required maxlength="10" />
    </section>

    <section @if ($formSection !== 'documents') hidden @endif aria-label="Documents and photo" class="grid gap-4 md:grid-cols-2">
        <div class="min-w-0 md:col-span-2">
            <label id="{{ $prefix }}-photo-label" for="{{ $prefix }}-photo" class="mb-1 block text-sm text-gray-600">Student photo @if (! $hasPhoto)<span aria-hidden="true">*</span>@endif</label>
            <div wire:ignore>
                <input id="{{ $prefix }}-photo" type="file" wire:model="photo" data-filepond data-livewire-property="photo" data-label-id="{{ $prefix }}-photo-label" accept="image/jpeg,image/png,image/webp" aria-describedby="{{ $prefix }}-photo-hint {{ $prefix }}-photo-error" class="w-full rounded border border-gray-300 p-2 text-sm aria-invalid:border-red-600">
                <p data-filepond-status role="alert" class="mt-1 text-xs text-red-600" hidden></p>
            </div>
            <p id="{{ $prefix }}-photo-hint" class="mt-1 text-xs text-gray-500">Passport-size JPG, PNG or WebP, up to 1 MB.{{ $hasPhoto ? ' Upload only to replace the current photo.' : '' }}</p>
            <p id="{{ $prefix }}-photo-error" role="alert" class="mt-1 text-xs text-red-600">@error('photo'){{ $message }}@enderror</p>
            @if ($hasPhoto && $photoUrl)
                <a href="{{ $photoUrl }}" target="_blank" rel="noopener" class="text-sm underline underline-offset-4">View current photo</a>
            @endif
        </div>
        @foreach (\App\Models\AdmissionApplication::DOCUMENT_TYPES as $type => $label)
            @php $existing = $existingDocuments->firstWhere('document_type', $type); @endphp
            <div wire:key="{{ $prefix }}-document-{{ $type }}" class="min-w-0">
                <label id="{{ $prefix }}-doc-{{ $type }}-label" for="{{ $prefix }}-doc-{{ $type }}" class="mb-1 block text-sm text-gray-600">{{ $label }}</label>
                <div wire:ignore>
                    <input id="{{ $prefix }}-doc-{{ $type }}" type="file" wire:model="documents.{{ $type }}" data-filepond data-livewire-property="documents.{{ $type }}" data-label-id="{{ $prefix }}-doc-{{ $type }}-label" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" aria-describedby="{{ $prefix }}-doc-{{ $type }}-error" class="w-full rounded border border-gray-300 p-2 text-sm aria-invalid:border-red-600">
                    <p data-filepond-status role="alert" class="mt-1 text-xs text-red-600" hidden></p>
                </div>
                <p id="{{ $prefix }}-doc-{{ $type }}-error" role="alert" class="mt-1 text-xs text-red-600">@error('documents.'.$type){{ $message }}@enderror</p>
                @if ($existing && ! $public)
                    <a href="{{ route('admissions.files.application-document', $existing->id) }}" class="text-sm underline underline-offset-4">Download current file ({{ $existing->original_name }})</a>
                @endif
            </div>
        @endforeach
        <p class="text-xs text-gray-500 md:col-span-2">Documents are optional at this stage: PDF, JPG or PNG, up to 2 MB each. Uploading a new file replaces the previous one.</p>
    </section>

    <section @if ($formSection !== 'review') hidden @endif aria-label="Review" class="flex flex-col gap-4">
        <p class="text-sm text-gray-600">Check the details below. Use the section tabs to make changes before submitting.</p>
        <dl class="grid gap-x-6 gap-y-3 text-sm md:grid-cols-3">
            @foreach ([
                'Student' => trim($form['first_name'].' '.$form['middle_name'].' '.$form['last_name']),
                'Date of birth' => $form['date_of_birth'],
                'Gender' => $genders[$form['gender']] ?? '',
                'Phone' => $form['phone'],
                'Email' => $form['email'],
                'Guardian' => trim($form['guardian_name'].($form['guardian_relation'] ? ' ('.$form['guardian_relation'].')' : '')),
                'Guardian phone' => $form['guardian_phone'],
                'Session' => $sessions[$form['academic_session_id']] ?? '',
                'Course' => $courses[$form['course_id']] ?? '',
                'Preferred class' => $classes[$form['academic_class_id']] ?? '',
                'Previous qualifications' => (string) count($educations),
                'City' => $form['city'],
                'State' => $form['state'],
            ] as $term => $value)
                <div wire:key="{{ $prefix }}-review-{{ \Illuminate\Support\Str::slug($term) }}">
                    <dt class="text-gray-600">{{ $term }}</dt>
                    <dd class="font-medium">{{ $value === '' ? 'Not provided' : $value }}</dd>
                </div>
            @endforeach
        </dl>
        @if ($public)
            <div class="hidden" aria-hidden="true">
                <label for="apply-website">Leave this field empty</label>
                <input id="apply-website" type="text" wire:model="website" tabindex="-1" autocomplete="off">
            </div>
            <label class="inline-flex items-start gap-2 text-sm">
                <input type="checkbox" wire:model="declaration" aria-describedby="apply-declaration-error" @error('declaration') aria-invalid="true" @enderror class="mt-1 size-4 accent-gray-600">
                <span>I confirm that the information provided is correct. <span aria-hidden="true">*</span></span>
            </label>
            <p id="apply-declaration-error" role="alert" class="text-xs text-red-600">@error('declaration'){{ $message }}@enderror</p>
        @endif
    </section>

    <p wire:loading wire:target="photo,documents" role="status" class="text-sm text-gray-600">Uploading file...</p>
    <div class="flex flex-wrap items-center justify-end gap-4">
        @unless ($public)
            <button type="button" wire:click="showList(false)" class="cursor-pointer text-sm underline underline-offset-4">Cancel</button>
        @endunless
        @if ($previousSection)
            <button type="button" wire:click="showSection('{{ $previousSection }}')" class="cursor-pointer rounded border border-gray-300 p-2 hover:bg-gray-100">Previous</button>
        @endif
        @if ($nextSection)
            <button type="button" wire:click="showSection('{{ $nextSection }}')" class="cursor-pointer rounded border border-gray-300 bg-gray-100 p-2 hover:bg-gray-200">Next</button>
        @else
            @if (! $public && $canDraft)
                <button type="button" wire:click="save(false)" wire:loading.attr="disabled" class="cursor-pointer rounded border border-gray-300 p-2 hover:bg-gray-100 disabled:opacity-50">Save as draft</button>
            @endif
            <button type="submit" wire:loading.attr="disabled" class="cursor-pointer rounded border border-gray-300 bg-gray-100 p-2 hover:bg-gray-200 disabled:opacity-50">{{ $submitLabel }}</button>
        @endif
    </div>
</form>
