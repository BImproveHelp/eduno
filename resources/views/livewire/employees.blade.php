<div class="flex w-full flex-col gap-6" data-employees>
    <p class="text-gray-600">Manage employees in this category. Employee codes remain reserved while in the bin.</p>
    @if ($notice)
        <p role="status" class="rounded border border-gray-300 p-4 text-sm text-gray-600">{{ $notice }}</p>
    @endif
    @if ($actionError)
        <p role="alert" class="rounded border border-red-600 p-4 text-sm text-red-600">{{ $actionError }}</p>
    @endif
    <nav aria-label="Employee sections" class="flex flex-wrap gap-2 border-b border-gray-300">
        <button type="button" wire:click="showList(false)" @if ($tab === 'list' && ! $showBin) aria-current="page" @endif class="cursor-pointer rounded-t px-4 py-2 text-sm {{ $tab === 'list' && ! $showBin ? 'bg-gray-200 font-semibold' : 'hover:bg-gray-100' }}">Employees</button>
        <button type="button" wire:click="create" @if ($tab === 'form') aria-current="page" @endif class="cursor-pointer rounded-t px-4 py-2 text-sm {{ $tab === 'form' ? 'bg-gray-200 font-semibold' : 'hover:bg-gray-100' }}">{{ $editingId ? 'Edit employee' : 'Add employee' }}</button>
        <button type="button" wire:click="showList(true)" @if ($tab === 'list' && $showBin) aria-current="page" @endif class="cursor-pointer rounded-t px-4 py-2 text-sm {{ $tab === 'list' && $showBin ? 'bg-gray-200 font-semibold' : 'hover:bg-gray-100' }}">Bin</button>
    </nav>

    @if ($tab === 'form')
        @php
            $formSections = ['personal' => 'Personal details', 'official' => 'Official details', 'contact' => 'Contact details', 'photo' => 'Photo & resume'];
            $sectionKeys = array_keys($formSections);
            $sectionIndex = array_search($formSection, $sectionKeys, true);
            $previousSection = $sectionIndex !== false && $sectionIndex > 0 ? $sectionKeys[$sectionIndex - 1] : null;
            $nextSection = $sectionIndex !== false ? ($sectionKeys[$sectionIndex + 1] ?? null) : null;
        @endphp
        <form wire:submit="save" novalidate class="flex flex-col gap-6 rounded border border-gray-300 p-4 sm:p-6">
            <div>
                <h2 class="text-xl font-semibold">{{ $editingId ? 'Edit employee' : 'Add employee' }}</h2>
                <p class="mt-2 text-sm text-gray-600">Fields marked * are required.</p>
            </div>
            @if ($errors->any())
                <p role="alert" class="text-sm text-red-600">Please correct the highlighted fields. Errors may also appear in other sections.</p>
            @endif
            <nav aria-label="Employee form sections" class="flex flex-wrap gap-2 border-b border-gray-300">
                @foreach ($formSections as $section => $label)
                    <button type="button" wire:click="showSection('{{ $section }}')" aria-pressed="{{ $formSection === $section ? 'true' : 'false' }}" class="cursor-pointer rounded-t px-3 py-2 text-sm {{ $formSection === $section ? 'bg-gray-200 font-semibold' : 'hover:bg-gray-100' }}">{{ $label }}</button>
                @endforeach
            </nav>

            <section @if ($formSection !== 'personal') hidden @endif aria-label="Personal details" class="grid gap-4 md:grid-cols-2">
                <div>
                    <label for="employee-category" class="mb-1 block text-sm text-gray-600">Employee category <span aria-hidden="true">*</span></label>
                    <select id="employee-category" wire:model="form.category" required aria-describedby="employee-category-error" @error('form.category') aria-invalid="true" @enderror class="w-full rounded border border-gray-300 p-2 aria-invalid:border-red-600">
                        <option value="">Select category</option><option value="teaching">Teaching</option><option value="non_teaching">Non-teaching</option><option value="contractual">Contractual</option>
                    </select>
                    <p id="employee-category-error" role="alert" class="mt-1 text-xs text-red-600">@error('form.category'){{ $message }}@enderror</p>
                </div>
                @foreach ([
                    'employee_code' => ['Employee code', 'text', 50, true],
                    'first_name' => ['First name', 'text', 255, true],
                    'middle_name' => ['Middle name', 'text', 255, false],
                    'last_name' => ['Last name', 'text', 255, true],
                    'date_of_birth' => ['Date of birth', 'date', null, false],
                ] as $field => [$label, $type, $max, $required])
                    <div wire:key="employee-{{ $field }}">
                        <label for="employee-{{ $field }}" class="mb-1 block text-sm text-gray-600">{{ $label }} @if ($required) <span aria-hidden="true">*</span> @endif</label>
                        <input id="employee-{{ $field }}" type="{{ $type }}" wire:model="form.{{ $field }}" @required($required) @if ($max) maxlength="{{ $max }}" @endif aria-describedby="employee-{{ $field }}-error" @error('form.'.$field) aria-invalid="true" @enderror class="w-full rounded border border-gray-300 p-2 aria-invalid:border-red-600">
                        <p id="employee-{{ $field }}-error" role="alert" class="mt-1 text-xs text-red-600">@error('form.'.$field){{ $message }}@enderror</p>
                        @if ($field === 'employee_code')
                            <p class="mt-1 text-xs text-gray-500">Letters, numbers, hyphens and underscores only; no spaces.</p>
                        @endif
                    </div>
                @endforeach
                <div>
                    <label for="employee-gender" class="mb-1 block text-sm text-gray-600">Gender</label>
                    <select id="employee-gender" wire:model="form.gender" aria-describedby="employee-gender-error" @error('form.gender') aria-invalid="true" @enderror class="w-full rounded border border-gray-300 p-2 aria-invalid:border-red-600">
                        <option value="">Not specified</option><option value="male">Male</option><option value="female">Female</option><option value="other">Other</option>
                    </select>
                    <p id="employee-gender-error" role="alert" class="mt-1 text-xs text-red-600">@error('form.gender'){{ $message }}@enderror</p>
                </div>
            </section>

            <section @if ($formSection !== 'official') hidden @endif aria-label="Official details" class="grid gap-4 md:grid-cols-2">
                <div>
                    <label for="employee-department" class="mb-1 block text-sm text-gray-600">Department <span aria-hidden="true">*</span></label>
                    <select id="employee-department" wire:model="form.department_id" required aria-describedby="employee-department-error" @error('form.department_id') aria-invalid="true" @enderror class="w-full rounded border border-gray-300 p-2 aria-invalid:border-red-600">
                        <option value="">Select department</option>
                        @foreach ($departments as $department)
                            <option value="{{ $department->id }}" wire:key="employee-department-{{ $department->id }}">{{ $department->department_name }}</option>
                        @endforeach
                    </select>
                    <p id="employee-department-error" role="alert" class="mt-1 text-xs text-red-600">@error('form.department_id'){{ $message }}@enderror</p>
                    @if ($departments->isEmpty()) <p class="mt-1 text-xs text-gray-600">Add a <a href="{{ route('departments.index') }}" class="underline">department</a> first.</p> @endif
                </div>
                <div>
                    <label for="employee-designation" class="mb-1 block text-sm text-gray-600">Designation <span aria-hidden="true">*</span></label>
                    <select id="employee-designation" wire:model="form.designation_id" required aria-describedby="employee-designation-error" @error('form.designation_id') aria-invalid="true" @enderror class="w-full rounded border border-gray-300 p-2 aria-invalid:border-red-600">
                        <option value="">Select designation</option>
                        @foreach ($designations as $designation)
                            <option value="{{ $designation->id }}" wire:key="employee-designation-{{ $designation->id }}">{{ $designation->designation_name }}</option>
                        @endforeach
                    </select>
                    <p id="employee-designation-error" role="alert" class="mt-1 text-xs text-red-600">@error('form.designation_id'){{ $message }}@enderror</p>
                    @if ($designations->isEmpty()) <p class="mt-1 text-xs text-gray-600">Add a <a href="{{ route('designations.index') }}" class="underline">designation</a> first.</p> @endif
                </div>
                <div>
                    <label for="employee-employment-type" class="mb-1 block text-sm text-gray-600">Employment type</label>
                    <select id="employee-employment-type" wire:model="form.employment_type" aria-describedby="employee-employment-type-error" @error('form.employment_type') aria-invalid="true" @enderror class="w-full rounded border border-gray-300 p-2 aria-invalid:border-red-600">
                        <option value="permanent">Permanent</option><option value="contract">Contract</option><option value="guest">Guest</option><option value="part_time">Part-time</option>
                    </select>
                    <p id="employee-employment-type-error" role="alert" class="mt-1 text-xs text-red-600">@error('form.employment_type'){{ $message }}@enderror</p>
                </div>
                @foreach ([
                    'joining_date' => ['Joining date', 'date', null, true],
                    'qualification' => ['Qualification', 'text', 255, false],
                    'experience' => ['Experience', 'text', 255, false],
                ] as $field => [$label, $type, $max, $required])
                    <div wire:key="employee-{{ $field }}">
                        <label for="employee-{{ $field }}" class="mb-1 block text-sm text-gray-600">{{ $label }} @if ($required) <span aria-hidden="true">*</span> @endif</label>
                        <input id="employee-{{ $field }}" type="{{ $type }}" wire:model="form.{{ $field }}" @required($required) @if ($max) maxlength="{{ $max }}" @endif aria-describedby="employee-{{ $field }}-error" @error('form.'.$field) aria-invalid="true" @enderror class="w-full rounded border border-gray-300 p-2 aria-invalid:border-red-600">
                        <p id="employee-{{ $field }}-error" role="alert" class="mt-1 text-xs text-red-600">@error('form.'.$field){{ $message }}@enderror</p>
                    </div>
                @endforeach
                <div>
                    <label for="employee-status" class="mb-1 block text-sm text-gray-600">Status</label>
                    <select id="employee-status" wire:model="form.status" aria-describedby="employee-status-error" @error('form.status') aria-invalid="true" @enderror class="w-full rounded border border-gray-300 p-2 aria-invalid:border-red-600">
                        <option value="active">Active</option><option value="inactive">Inactive</option><option value="resigned">Resigned</option><option value="terminated">Terminated</option>
                    </select>
                    <p id="employee-status-error" role="alert" class="mt-1 text-xs text-red-600">@error('form.status'){{ $message }}@enderror</p>
                </div>
            </section>

            <section @if ($formSection !== 'contact') hidden @endif aria-label="Contact details" class="grid gap-4 md:grid-cols-2">
                @foreach ([
                    'phone' => ['Phone', 'tel', 16, true],
                    'alternative_phone' => ['Alternative phone', 'tel', 16, false],
                    'email' => ['Email', 'email', 255, false],
                ] as $field => [$label, $type, $max, $required])
                    <div wire:key="employee-{{ $field }}">
                        <label for="employee-{{ $field }}" class="mb-1 block text-sm text-gray-600">{{ $label }} @if ($required) <span aria-hidden="true">*</span> @endif</label>
                        <input id="employee-{{ $field }}" type="{{ $type }}" maxlength="{{ $max }}" wire:model="form.{{ $field }}" @required($required) aria-describedby="employee-{{ $field }}-error" @error('form.'.$field) aria-invalid="true" @enderror class="w-full rounded border border-gray-300 p-2 aria-invalid:border-red-600">
                        <p id="employee-{{ $field }}-error" role="alert" class="mt-1 text-xs text-red-600">@error('form.'.$field){{ $message }}@enderror</p>
                    </div>
                @endforeach
                @foreach (['current_address' => 'Current address', 'permanent_address' => 'Permanent address'] as $field => $label)
                    <div wire:key="employee-{{ $field }}">
                        <label for="employee-{{ $field }}" class="mb-1 block text-sm text-gray-600">{{ $label }}</label>
                        <textarea id="employee-{{ $field }}" wire:model="form.{{ $field }}" maxlength="5000" rows="3" aria-describedby="employee-{{ $field }}-error" @error('form.'.$field) aria-invalid="true" @enderror class="w-full rounded border border-gray-300 p-2 aria-invalid:border-red-600"></textarea>
                        <p id="employee-{{ $field }}-error" role="alert" class="mt-1 text-xs text-red-600">@error('form.'.$field){{ $message }}@enderror</p>
                    </div>
                @endforeach
            </section>

            <section @if ($formSection !== 'photo') hidden @endif aria-label="Photo and resume" class="grid gap-4 md:grid-cols-2">
                <div>
                    <label id="employee-photo-label" for="employee-photo" class="mb-1 block text-sm text-gray-600">Employee photo</label>
                    <div wire:ignore>
                        <input id="employee-photo" type="file" wire:model="photo" data-filepond data-livewire-property="photo" data-label-id="employee-photo-label" accept="image/jpeg,image/png,image/webp" aria-describedby="employee-photo-hint employee-photo-error" class="w-full rounded border border-gray-300 p-2 text-sm aria-invalid:border-red-600">
                        <p data-filepond-status role="alert" class="mt-1 text-xs text-red-600" hidden></p>
                    </div>
                    <p id="employee-photo-hint" class="mt-1 text-xs text-gray-500">JPG, PNG or WebP, up to 5 MB and 5000 x 5000 pixels. Replacing it is optional.</p>
                    <p id="employee-photo-error" role="alert" class="mt-1 text-xs text-red-600">@error('photo'){{ $message }}@enderror</p>
                    @if ($editingEmployee?->photo)
                        <a href="{{ route('employees.photo', $editingEmployee->id) }}" target="_blank" rel="noopener" class="text-sm underline">View current photo</a>
                    @endif
                </div>
                <div>
                    <label id="employee-resume-label" for="employee-resume" class="mb-1 block text-sm text-gray-600">Resume <span aria-hidden="true">*</span></label>
                    <div wire:ignore>
                        <input id="employee-resume" type="file" wire:model="resume" data-filepond data-livewire-property="resume" data-label-id="employee-resume-label" accept=".pdf,.docx,application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document" @required(! $editingEmployee?->resume) aria-describedby="employee-resume-hint employee-resume-error" class="w-full rounded border border-gray-300 p-2 text-sm aria-invalid:border-red-600">
                        <p data-filepond-status role="alert" class="mt-1 text-xs text-red-600" hidden></p>
                    </div>
                    <p id="employee-resume-hint" class="mt-1 text-xs text-gray-500">PDF or DOCX, up to 2 MB. An existing resume may be kept or replaced.</p>
                    <p id="employee-resume-error" role="alert" class="mt-1 text-xs text-red-600">@error('resume'){{ $message }}@enderror</p>
                    @if ($editingEmployee?->resume)
                        <a href="{{ route('employees.resume', $editingEmployee->id) }}" class="text-sm underline">Download current resume</a>
                    @endif
                </div>
            </section>
            <p wire:loading wire:target="photo,resume" role="status" class="text-sm text-gray-600">Uploading attachment...</p>
            <div class="flex flex-wrap justify-end gap-4">
                @if ($previousSection)
                    <button type="button" wire:click="showSection('{{ $previousSection }}')" class="cursor-pointer rounded border border-gray-300 p-2 hover:bg-gray-100">Previous</button>
                @endif
                @if ($nextSection)
                    <button type="button" wire:click="showSection('{{ $nextSection }}')" class="cursor-pointer rounded border border-gray-300 bg-gray-100 p-2 hover:bg-gray-200">Next</button>
                @elseif ($formSection === 'photo')
                    <button type="button" wire:click="showList(false)" class="cursor-pointer text-sm underline underline-offset-4">Cancel</button>
                    <button type="submit" wire:loading.attr="disabled" class="w-full cursor-pointer rounded border border-gray-300 bg-gray-100 p-2 hover:bg-gray-200 disabled:opacity-50 sm:w-auto">{{ $editingId ? 'Save changes' : 'Add employee' }}</button>
                @endif
            </div>
        </form>
    @endif

    <section wire:key="employee-table-section" @if ($tab !== 'list') hidden @endif class="min-w-0 rounded border border-gray-300 p-4 sm:p-6" aria-label="Employee table">
        <h2 class="mb-4 text-xl font-semibold">{{ $showBin ? 'Employee bin' : 'Employees' }}</h2>
        <div wire:ignore data-employee-table data-url="{{ route('employees.data') }}" data-category="{{ $category }}">
            <p data-table-error role="alert" class="mb-3 text-sm text-red-600" hidden></p>
            <div class="overflow-x-auto">
                <table class="display w-full text-left text-sm">
                    <thead><tr><th>Code</th><th>Name</th><th>Department</th><th>Designation</th><th>Status</th><th>Actions</th></tr></thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </section>
</div>
