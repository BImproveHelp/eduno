<div class="flex w-full flex-col gap-6">
    <header class="flex flex-col gap-2">
        <h1 class="text-4xl font-bold">{{ $definition['title'] }}</h1>
        <p class="text-sm text-gray-600">Manage organisation-owned academic information.</p>
    </header>

    @if ($notice)
        <p role="status" class="rounded border border-gray-300 p-4 text-sm text-gray-600">{{ $notice }}</p>
    @endif
    @if ($actionError)
        <p role="alert" class="rounded border border-red-600 p-4 text-sm text-red-600">{{ $actionError }}</p>
    @endif

    @if (in_array($resource, ['calendar', 'holidays'], true))
        @include('livewire.partials.academic-calendar')
    @else

    <form wire:submit="save" novalidate class="flex flex-col gap-4 rounded border border-gray-300 p-4 sm:p-6">
        <h2 class="text-xl font-semibold">{{ $editingId ? 'Edit' : 'Add' }} {{ $definition['label'] }}</h2>
        <p class="text-sm text-gray-600">Fields marked * are required.</p>
        <div class="grid gap-4 md:grid-cols-2">
            @foreach ($definition['fields'] as $field)
                @php
                    $required = in_array($field, [
                        'title', 'agency', 'subject_code', 'name', 'course_semester_id', 'subject_id',
                        'code', 'status', 'curriculum_unit_id', 'curriculum_lesson_id',
                        'starts_on', 'ends_on', 'position', 'material_type',
                    ], true);
                    $label = match ($field) {
                        'starts_on' => 'Start date',
                        'ends_on' => 'End date',
                        'academic_session_id' => 'Academic session',
                        'course_semester_id' => 'Course semester',
                        'subject_id' => 'Subject',
                        'subject_code' => 'Subject code',
                        'curriculum_unit_id' => 'Unit',
                        'curriculum_lesson_id' => 'Lesson',
                        'material_type' => 'Material type',
                        'expires_on' => 'Expiry date',
                        'awarded_on' => 'Awarded date',
                        'position' => 'Display order',
                        default => str($field)->replace('_', ' ')->title()->toString(),
                    };
                    $required = $required || ($resource === 'outcomes' && $field === 'description');
                    $id = 'academic-'.$field;
                @endphp
                <div @class(['md:col-span-2' => in_array($field, ['details', 'content', 'description'], true)]) wire:key="academic-field-{{ $field }}">
                    <label for="{{ $id }}" class="mb-1 block text-sm text-gray-600">
                        {{ $label }} @if ($required)<span aria-hidden="true">*</span>@endif
                    </label>
                    @if (isset($parents[$field]))
                        <select id="{{ $id }}" wire:model="form.{{ $field }}" @required($required)
                            aria-describedby="{{ $id }}-error" @error('form.'.$field) aria-invalid="true" @enderror
                            class="w-full rounded border border-gray-300 p-2 focus:outline-2 focus:outline-offset-2 focus:outline-gray-500 aria-invalid:border-red-600">
                            <option value="">Select {{ strtolower($label) }}</option>
                            @foreach ($parents[$field] as $optionId => $option)
                                <option value="{{ $optionId }}" wire:key="{{ $id }}-{{ $optionId }}">{{ $option }}</option>
                            @endforeach
                        </select>
                        @if ($parents[$field] === [])
                            <p class="mt-1 text-xs text-gray-600">No {{ strtolower($label) }} available. Add the required parent record first.</p>
                        @endif
                        @if ($field === 'subject_id')
                            <p class="mt-1 text-xs text-gray-600">
                                <a href="{{ route('academic-content.subjects') }}" class="underline underline-offset-4">Manage the subject catalog</a>.
                            </p>
                        @endif
                    @elseif ($field === 'status')
                        <select id="{{ $id }}" wire:model="form.status" required aria-describedby="{{ $id }}-error"
                            @error('form.status') aria-invalid="true" @enderror
                            class="w-full rounded border border-gray-300 p-2 focus:outline-2 focus:outline-offset-2 focus:outline-gray-500 aria-invalid:border-red-600">
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                        </select>
                    @elseif ($field === 'material_type')
                        <select id="{{ $id }}" wire:model.live="form.material_type" required aria-describedby="{{ $id }}-error"
                            @error('form.material_type') aria-invalid="true" @enderror
                            class="w-full rounded border border-gray-300 p-2 focus:outline-2 focus:outline-offset-2 focus:outline-gray-500 aria-invalid:border-red-600">
                            <option value="external">External link</option>
                            <option value="file">Private file</option>
                        </select>
                    @elseif (in_array($field, ['details', 'content', 'description'], true))
                        <textarea id="{{ $id }}" wire:model="form.{{ $field }}" rows="{{ $field === 'details' ? 3 : 6 }}"
                            @required($required) aria-describedby="{{ $id }}-error"
                            @error('form.'.$field) aria-invalid="true" @enderror
                            class="w-full rounded border border-gray-300 p-2 focus:outline-2 focus:outline-offset-2 focus:outline-gray-500 aria-invalid:border-red-600"></textarea>
                    @elseif ($field === 'url')
                        @if ($form['material_type'] === 'external')
                            <input id="{{ $id }}" type="url" maxlength="2048" wire:model="form.url" required aria-describedby="{{ $id }}-error"
                                @error('form.url') aria-invalid="true" @enderror
                                class="w-full rounded border border-gray-300 p-2 focus:outline-2 focus:outline-offset-2 focus:outline-gray-500 aria-invalid:border-red-600">
                        @endif
                    @else
                        <input id="{{ $id }}" type="{{ in_array($field, ['starts_on', 'ends_on', 'awarded_on', 'expires_on'], true) ? 'date' : (in_array($field, ['credits', 'position'], true) ? 'number' : 'text') }}"
                            @if ($field === 'credits') min="0" step="1" @elseif ($field === 'position') min="1" step="1" @endif
                            wire:model="form.{{ $field }}" @required($required) aria-describedby="{{ $id }}-error"
                            @error('form.'.$field) aria-invalid="true" @enderror
                            class="w-full rounded border border-gray-300 p-2 focus:outline-2 focus:outline-offset-2 focus:outline-gray-500 aria-invalid:border-red-600">
                    @endif
                    <p id="{{ $id }}-error" role="alert" class="mt-1 text-xs text-red-600">@error('form.'.$field){{ $message }}@enderror</p>
                </div>
            @endforeach
            @if ($resource === 'materials' && $form['material_type'] === 'file')
                <div class="md:col-span-2">
                    <label for="academic-upload" id="academic-upload-label" class="mb-1 block text-sm text-gray-600">Private file
                        @if (! $editingId || ! $this->editingHasFile())<span aria-hidden="true">*</span>@endif
                    </label>
                    <input id="academic-upload" type="file" data-filepond data-livewire-property="upload" data-label-id="academic-upload-label"
                        aria-describedby="academic-upload-error academic-upload-status" @error('upload') aria-invalid="true" @enderror
                        class="w-full rounded border border-gray-300 p-2 focus:outline-2 focus:outline-offset-2 focus:outline-gray-500 aria-invalid:border-red-600">
                    <p id="academic-upload-error" role="alert" class="mt-1 text-xs text-red-600">@error('upload'){{ $message }}@enderror</p>
                    <p id="academic-upload-status" data-filepond-status role="status" hidden class="mt-1 text-xs text-red-600"></p>
                    <p class="mt-1 text-xs text-gray-600">Maximum file size: 10 MB.</p>
                    @if ($editingId && $this->editingHasFile())
                        <p class="mt-1 text-xs text-gray-600">A private file is already attached. Upload a replacement or leave this blank.</p>
                    @endif
                </div>
            @endif
        </div>
        <div class="flex flex-wrap justify-end gap-4">
            @if ($editingId)
                <button type="button" wire:click="cancelEdit" class="cursor-pointer text-sm underline underline-offset-4">Cancel</button>
            @endif
            <button type="submit" wire:loading.attr="disabled" wire:target="save,upload"
                class="w-full cursor-pointer rounded border border-gray-300 bg-gray-100 p-2 hover:bg-gray-200 disabled:opacity-50 sm:w-auto">
                {{ $editingId ? 'Save changes' : 'Add '.$definition['label'] }}
            </button>
        </div>
    </form>

    <section class="flex min-w-0 flex-col gap-4 rounded border border-gray-300 p-4 sm:p-6" aria-labelledby="academic-list-heading">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <h2 id="academic-list-heading" class="text-xl font-semibold">{{ match ($resource) { 'calendar' => 'Manage calendar events', 'holidays' => 'Manage holidays', default => $definition['title'] } }}</h2>
            @if ($resource === 'subject-mapping')
                <a href="{{ route('academic-content.subjects') }}" class="text-sm underline underline-offset-4">Manage subject catalog</a>
            @endif
            @if ($definition['search'] !== [])
                <div class="w-full sm:w-64">
                    <label for="academic-search" class="mb-1 block text-sm text-gray-600">Search</label>
                    <input id="academic-search" type="search" maxlength="120" wire:model.live.debounce.300ms="search"
                        class="w-full rounded border border-gray-300 p-2 focus:outline-2 focus:outline-offset-2 focus:outline-gray-500">
                </div>
            @endif
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-gray-300 text-gray-600">
                    <tr>
                        @foreach ($definition['columns'] as $column)
                            <th scope="col" class="p-3">{{ match ($column) {
                                'starts_on' => 'Start date', 'ends_on' => 'End date', 'academic_session_id' => 'Academic session',
                                'subject_id' => 'Subject', 'course_semester_id' => 'Course semester', 'curriculum_unit_id' => 'Unit',
                                'curriculum_lesson_id' => 'Lesson', 'subject_code' => 'Code', 'expires_on' => 'Expiry',
                                'material_type' => 'Delivery', 'position' => 'Order', default => str($column)->replace('_', ' ')->title(),
                            } }}</th>
                        @endforeach
                        <th scope="col" class="p-3">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($records as $record)
                        <tr wire:key="academic-row-{{ $record->id }}" class="border-b border-gray-300">
                            @foreach ($definition['columns'] as $column)
                                <td class="p-3">
                                    @if ($column === 'academic_session_id')
                                        {{ $record->academicSession?->start_year ? $record->academicSession->start_year.' - '.$record->academicSession->end_year : 'All sessions' }}
                                    @elseif ($column === 'course_semester_id')
                                        {{ $record->courseSemester?->course?->course_name }} — Semester {{ $record->courseSemester?->number }}
                                    @elseif ($column === 'subject_id')
                                        {{ $record->subject?->subject_code }} — {{ $record->subject?->name }}
                                    @elseif ($column === 'curriculum_unit_id')
                                        {{ $record->curriculumUnit?->title }}
                                    @elseif ($column === 'curriculum_lesson_id')
                                        {{ $record->lesson?->title }}
                                    @elseif ($column === 'starts_on' || $column === 'ends_on' || $column === 'expires_on')
                                        {{ $record->getAttribute($column)?->format('Y-m-d') ?? 'Not set' }}
                                    @elseif ($column === 'status')
                                        {{ $record->status ? 'Active' : 'Inactive' }}
                                    @elseif ($column === 'material_type')
                                        @if ($record->material_type === 'file')
                                            <a href="{{ route('academic-content.material-download', $record->id) }}" class="underline underline-offset-4">Download private file</a>
                                        @else
                                            <a href="{{ $record->url }}" target="_blank" rel="noopener noreferrer" class="underline underline-offset-4">Open external link</a>
                                        @endif
                                    @else
                                        {{ $record->getAttribute($column) ?? 'Not set' }}
                                    @endif
                                </td>
                            @endforeach
                            <td class="p-3">
                                <div class="flex flex-wrap gap-3">
                                    <button type="button" wire:click="edit({{ $record->id }})" class="cursor-pointer underline underline-offset-4">Edit</button>
                                    <button type="button" wire:click="delete({{ $record->id }})" wire:confirm="Delete this {{ $definition['label'] }}? This cannot be undone." class="cursor-pointer underline underline-offset-4">Delete</button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ count($definition['columns']) + 1 }}" class="p-3 text-gray-600">No records found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $records->links() }}
    </section>
    @endif
</div>
