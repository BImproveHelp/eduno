<div class="flex w-full flex-col gap-6" data-courses>
    <p class="text-gray-600">Create and manage courses for your organisation.</p>
    @if ($notice)
        <p role="status" class="rounded border border-gray-300 p-4 text-sm text-gray-600">{{ $notice }}</p>
    @endif
    @if ($actionError)
        <p role="alert" class="rounded border border-red-600 p-4 text-sm text-red-600">{{ $actionError }}</p>
    @endif

    <nav aria-label="Course sections" class="flex flex-wrap gap-2 border-b border-gray-300">
        <button type="button" wire:click="showList(false)" @if ($tab === 'list' && ! $showBin) aria-current="page" @endif class="cursor-pointer rounded-t px-4 py-2 text-sm {{ $tab === 'list' && ! $showBin ? 'bg-gray-200 font-semibold' : 'hover:bg-gray-100' }}">Courses</button>
        <button type="button" wire:click="create" @if ($tab === 'form') aria-current="page" @endif class="cursor-pointer rounded-t px-4 py-2 text-sm {{ $tab === 'form' ? 'bg-gray-200 font-semibold' : 'hover:bg-gray-100' }}">{{ $editingId ? 'Edit course' : 'Add course' }}</button>
        <button type="button" wire:click="showList(true)" @if ($tab === 'list' && $showBin) aria-current="page" @endif class="cursor-pointer rounded-t px-4 py-2 text-sm {{ $tab === 'list' && $showBin ? 'bg-gray-200 font-semibold' : 'hover:bg-gray-100' }}">Bin</button>
    </nav>

    @if ($tab === 'form')
        <form wire:submit="save" novalidate class="flex flex-col gap-6 rounded border border-gray-300 p-4 sm:p-6">
            <div>
                <h2 class="text-xl font-semibold">{{ $editingId ? 'Edit course' : 'Add course' }}</h2>
                <p class="mt-2 text-sm text-gray-600">Fields marked * are required.</p>
            </div>
            <div class="grid gap-4 md:grid-cols-2">
                <div class="min-w-0">
                    <label for="course-department" class="mb-1 block text-sm text-gray-600">Department <span aria-hidden="true">*</span></label>
                    <select id="course-department" wire:model="form.department_id" required aria-describedby="course-department-error" @error('form.department_id') aria-invalid="true" @enderror class="w-full rounded border border-gray-300 p-2 aria-invalid:border-red-600">
                        <option value="">Select department</option>
                        @foreach ($departments as $department)
                            <option value="{{ $department->id }}" wire:key="course-department-{{ $department->id }}">{{ $department->department_name }}</option>
                        @endforeach
                    </select>
                    <p id="course-department-error" role="alert" class="mt-1 text-xs text-red-600">@error('form.department_id'){{ $message }}@enderror</p>
                    @if ($departments->isEmpty())
                        <p class="mt-1 text-xs text-gray-600">Add a <a href="{{ route('departments.index') }}" class="underline">department</a> first.</p>
                    @endif
                </div>
                @foreach ([
                    'course_code' => ['Course code', 'text', 50, true],
                    'course_name' => ['Course name', 'text', 255, true],
                    'short_name' => ['Short name', 'text', 100, true],
                    'registration_under' => ['Registration under', 'text', 255, true],
                    'course_type' => ['Course type', 'text', 100, true],
                    'duration' => ['Duration', 'number', null, true],
                    'total_semesters' => ['Total semesters', 'number', null, true],
                    'course_fee' => ['Course fee', 'number', null, true],
                    'admission_fee' => ['Admission fee', 'number', null, false],
                    'exam_fee' => ['Exam fee', 'number', null, false],
                    'registration_fee' => ['Registration fee', 'number', null, false],
                    'seat_capacity' => ['Seat capacity', 'number', null, false],
                ] as $field => [$label, $type, $max, $required])
                    <div class="min-w-0" wire:key="course-field-{{ $field }}">
                        <label for="course-{{ $field }}" class="mb-1 block text-sm text-gray-600">{{ $label }} @if ($required) <span aria-hidden="true">*</span> @endif</label>
                        <input id="course-{{ $field }}" type="{{ $type }}" wire:model="form.{{ $field }}" @required($required)
                            @if ($max) maxlength="{{ $max }}" @endif
                            @if ($type === 'number') min="{{ str_ends_with($field, 'fee') ? '0' : '1' }}" step="{{ str_ends_with($field, 'fee') ? '0.01' : '1' }}" @endif
                            aria-describedby="course-{{ $field }}-error" @error('form.'.$field) aria-invalid="true" @enderror
                            class="w-full rounded border border-gray-300 p-2 aria-invalid:border-red-600">
                        <p id="course-{{ $field }}-error" role="alert" class="mt-1 text-xs text-red-600">@error('form.'.$field){{ $message }}@enderror</p>
                        @if ($field === 'course_code')
                            <p class="mt-1 text-xs text-gray-500">Letters, numbers, hyphens and underscores only; no spaces.</p>
                        @endif
                    </div>
                    @if ($field === 'duration')
                        <div class="min-w-0">
                            <label for="course-duration-type" class="mb-1 block text-sm text-gray-600">Duration type <span aria-hidden="true">*</span></label>
                            <select id="course-duration-type" wire:model="form.duration_type" required aria-describedby="course-duration-type-error" @error('form.duration_type') aria-invalid="true" @enderror class="w-full rounded border border-gray-300 p-2 aria-invalid:border-red-600">
                                <option value="">Select duration type</option>
                                <option value="days">Days</option><option value="months">Months</option><option value="years">Years</option>
                            </select>
                            <p id="course-duration-type-error" role="alert" class="mt-1 text-xs text-red-600">@error('form.duration_type'){{ $message }}@enderror</p>
                        </div>
                    @endif
                @endforeach
                <div class="min-w-0 md:col-span-2">
                    <label for="course-description" class="mb-1 block text-sm text-gray-600">Description</label>
                    <textarea id="course-description" wire:model="form.description" maxlength="5000" rows="4" aria-describedby="course-description-error" @error('form.description') aria-invalid="true" @enderror class="w-full rounded border border-gray-300 p-2 aria-invalid:border-red-600"></textarea>
                    <p id="course-description-error" role="alert" class="mt-1 text-xs text-red-600">@error('form.description'){{ $message }}@enderror</p>
                </div>
                <div class="min-w-0">
                    <label id="course-image-label" for="course-image" class="mb-1 block text-sm text-gray-600">Course image</label>
                    <div wire:ignore>
                        <input id="course-image" type="file" wire:model="image" data-filepond data-livewire-property="image" data-label-id="course-image-label" accept="image/jpeg,image/png,image/webp" aria-describedby="course-image-hint course-image-error" class="w-full rounded border border-gray-300 p-2 text-sm">
                        <p data-filepond-status role="alert" class="mt-1 text-xs text-red-600" hidden></p>
                    </div>
                    <p id="course-image-hint" class="mt-1 text-xs text-gray-500">JPG, PNG or WebP, up to 5 MB and 5000 × 5000 pixels. Replacing it is optional.</p>
                    <p id="course-image-error" role="alert" class="mt-1 text-xs text-red-600">@error('image'){{ $message }}@enderror</p>
                    @if ($editingCourse?->course_image)
                        <a href="{{ route('courses.attachment', [$editingCourse->id, 'image']) }}" target="_blank" rel="noopener" class="text-sm underline">View current image</a>
                    @endif
                </div>
                <div class="min-w-0">
                    <label id="course-brochure-label" for="course-brochure" class="mb-1 block text-sm text-gray-600">Course brochure</label>
                    <div wire:ignore>
                        <input id="course-brochure" type="file" wire:model="brochure" data-filepond data-livewire-property="brochure" data-label-id="course-brochure-label" accept="application/pdf" aria-describedby="course-brochure-hint course-brochure-error" class="w-full rounded border border-gray-300 p-2 text-sm">
                        <p data-filepond-status role="alert" class="mt-1 text-xs text-red-600" hidden></p>
                    </div>
                    <p id="course-brochure-hint" class="mt-1 text-xs text-gray-500">PDF, up to 2 MB. Replacing it is optional.</p>
                    <p id="course-brochure-error" role="alert" class="mt-1 text-xs text-red-600">@error('brochure'){{ $message }}@enderror</p>
                    @if ($editingCourse?->course_brochure)
                        <a href="{{ route('courses.attachment', [$editingCourse->id, 'brochure']) }}" class="text-sm underline">Download current brochure</a>
                    @endif
                </div>
                <div class="md:col-span-2">
                    <label for="course-status" class="inline-flex cursor-pointer items-center gap-3 text-sm text-gray-600">
                        <input id="course-status" type="checkbox" role="switch" wire:model="form.status" aria-describedby="course-status-error" @error('form.status') aria-invalid="true" @enderror class="peer sr-only">
                        <span aria-hidden="true" class="relative h-6 w-11 rounded-full bg-gray-300 peer-checked:bg-gray-600 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-gray-500 after:absolute after:top-1 after:left-1 after:size-4 after:rounded-full after:bg-white after:transition-transform peer-checked:after:translate-x-5"></span>
                        Active
                    </label>
                    <p id="course-status-error" role="alert" class="mt-1 text-xs text-red-600">@error('form.status'){{ $message }}@enderror</p>
                </div>
            </div>
            <p wire:loading wire:target="image,brochure" role="status" class="text-sm text-gray-600">Uploading attachment...</p>
            <div class="flex flex-wrap justify-end gap-4">
                <button type="button" wire:click="showList(false)" class="cursor-pointer text-sm underline underline-offset-4">Cancel</button>
                <button type="submit" wire:loading.attr="disabled" class="w-full cursor-pointer rounded border border-gray-300 bg-gray-100 p-2 hover:bg-gray-200 disabled:opacity-50 sm:w-auto">{{ $editingId ? 'Save changes' : 'Add course' }}</button>
            </div>
        </form>
    @endif

    <section wire:key="courses-table-section" @if ($tab !== 'list') hidden @endif class="min-w-0 rounded border border-gray-300 p-4 sm:p-6" aria-label="Course table">
        <h2 class="mb-4 text-xl font-semibold">{{ $showBin ? 'Course bin' : 'Courses' }}</h2>
        <div wire:ignore data-course-table data-url="{{ route('courses.data') }}">
            <p data-table-error role="alert" class="mb-3 text-sm text-red-600" hidden></p>
            <div class="overflow-x-auto">
                <table class="display w-full text-left text-sm">
                    <thead><tr><th>Code</th><th>Course</th><th>Department</th><th>Type</th><th>Status</th><th>Actions</th></tr></thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </section>
</div>
