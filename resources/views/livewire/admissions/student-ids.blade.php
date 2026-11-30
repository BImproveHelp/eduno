@php
    $switchTrack = 'relative h-6 w-11 shrink-0 rounded-full bg-gray-300 peer-checked:bg-gray-600 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-gray-500 after:absolute after:top-1 after:left-1 after:size-4 after:rounded-full after:bg-white after:transition-transform peer-checked:after:translate-x-5';
    $selectedIds = array_map('intval', $selected);
@endphp
<div class="flex w-full flex-col gap-6">
    <p class="text-gray-600">Set the student ID format, generate IDs for registered students and print ID cards. Issued IDs are never reused.</p>
    @if ($notice)
        <p role="status" class="rounded border border-gray-300 p-4 text-sm text-gray-600">{{ $notice }}</p>
    @endif
    @if ($actionError)
        <p role="alert" class="rounded border border-red-600 p-4 text-sm text-red-600">{{ $actionError }}</p>
    @endif

    <form wire:submit="saveSettings" novalidate class="flex flex-col gap-4 rounded border border-gray-300 p-4 sm:p-6" aria-labelledby="id-format-heading">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h2 id="id-format-heading" class="text-xl font-semibold">ID format</h2>
                <p class="mt-1 text-sm text-gray-600">The year comes from the student's academic session.</p>
            </div>
            <p class="rounded border border-gray-300 bg-gray-50 px-3 py-2 text-sm">Next ID preview: <strong class="font-mono">{{ $preview }}</strong> <span class="text-gray-600">(next number {{ $nextNumber }})</span></p>
        </div>
        <div class="grid gap-4 md:grid-cols-4">
            <x-field id="id-prefix" label="Prefix" model="settings.prefix" required maxlength="10" live hint="Letters and numbers only." />
            <x-field id="id-separator" label="Separator" model="settings.separator" :options="\App\Livewire\StudentIdGeneration::SEPARATORS" required live />
            <x-field id="id-padding" label="Number length" model="settings.padding" type="number" required min="3" max="8" live hint="Digits, padded with zeros." />
            <x-field id="id-validity" label="Card validity (months)" model="settings.card_valid_months" type="number" min="1" max="120" hint="Leave empty for no expiry." />
        </div>
        <div class="flex flex-wrap gap-6">
            <label class="inline-flex cursor-pointer items-center gap-3">
                <input type="checkbox" role="switch" wire:model.live="settings.include_year" class="peer sr-only">
                <span aria-hidden="true" class="{{ $switchTrack }}"></span>
                <span class="text-sm">Include session year</span>
            </label>
            <label class="inline-flex cursor-pointer items-center gap-3">
                <input type="checkbox" role="switch" wire:model.live="settings.include_course_code" class="peer sr-only">
                <span aria-hidden="true" class="{{ $switchTrack }}"></span>
                <span class="text-sm">Include course code</span>
            </label>
        </div>
        <div class="flex justify-end">
            <button type="submit" wire:loading.attr="disabled" wire:target="saveSettings" class="cursor-pointer rounded border border-gray-300 bg-gray-100 p-2 hover:bg-gray-200 disabled:opacity-50">Save format</button>
        </div>
    </form>

    <section class="flex min-w-0 flex-col gap-4 rounded border border-gray-300 p-4 sm:p-6" aria-labelledby="id-students-heading">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h2 id="id-students-heading" class="text-xl font-semibold">Students</h2>
            <div class="flex flex-wrap gap-3">
                <button type="button" wire:click="generateSelected" wire:loading.attr="disabled" @disabled($selectedIds === []) class="cursor-pointer rounded border border-gray-300 bg-gray-100 p-2 text-sm hover:bg-gray-200 disabled:cursor-not-allowed disabled:opacity-50">Generate for selected ({{ count($selectedIds) }})</button>
                @if ($selectedIds !== [])
                    <a href="{{ route('admissions.id-cards', ['ids' => implode(',', $selectedIds)]) }}" target="_blank" rel="noopener" class="rounded border border-gray-300 p-2 text-sm hover:bg-gray-100">Print ID cards for selected</a>
                @endif
            </div>
        </div>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
            <div>
                <label for="id-search" class="mb-1 block text-sm text-gray-600">Search</label>
                <input id="id-search" type="search" maxlength="100" wire:model.live.debounce.300ms="search" class="w-full rounded border border-gray-300 p-2">
            </div>
            <div>
                <label for="id-session" class="mb-1 block text-sm text-gray-600">Session</label>
                <select id="id-session" wire:model.live="sessionFilter" class="w-full rounded border border-gray-300 p-2">
                    <option value="">All</option>
                    @foreach ($sessions as $value => $text)<option value="{{ $value }}">{{ $text }}</option>@endforeach
                </select>
            </div>
            <div>
                <label for="id-course" class="mb-1 block text-sm text-gray-600">Course</label>
                <select id="id-course" wire:model.live="courseFilter" class="w-full rounded border border-gray-300 p-2">
                    <option value="">All</option>
                    @foreach ($courses as $value => $text)<option value="{{ $value }}">{{ $text }}</option>@endforeach
                </select>
            </div>
            <div>
                <label for="id-class" class="mb-1 block text-sm text-gray-600">Class</label>
                <select id="id-class" wire:model.live="classFilter" @disabled($classes === []) class="w-full rounded border border-gray-300 p-2 disabled:bg-gray-100">
                    <option value="">All</option>
                    @foreach ($classes as $value => $text)<option value="{{ $value }}">{{ $text }}</option>@endforeach
                </select>
            </div>
            <label class="inline-flex cursor-pointer items-center gap-3 self-end pb-2">
                <input type="checkbox" role="switch" wire:model.live="withoutCode" class="peer sr-only">
                <span aria-hidden="true" class="{{ $switchTrack }}"></span>
                <span class="text-sm">Without ID only</span>
            </label>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-gray-300 text-gray-600">
                    <tr><th scope="col" class="p-3"><span class="sr-only">Select</span></th><th scope="col" class="p-3">Admission no.</th><th scope="col" class="p-3">Name</th><th scope="col" class="p-3">Course / class</th><th scope="col" class="p-3">Session</th><th scope="col" class="p-3">Student ID</th><th scope="col" class="p-3">Actions</th></tr>
                </thead>
                <tbody>
                    @forelse ($students as $student)
                        <tr wire:key="id-row-{{ $student->id }}" class="border-b border-gray-300">
                            <td class="p-3"><input type="checkbox" wire:model.live="selected" value="{{ $student->id }}" aria-label="Select {{ $student->fullName() }}" class="size-4 accent-gray-600"></td>
                            <td class="p-3">{{ $student->admission_no }}</td>
                            <td class="p-3">{{ $student->fullName() }}</td>
                            <td class="p-3">{{ $student->course?->course_name }} / {{ $student->academicClass?->name }}</td>
                            <td class="p-3">{{ $student->academicSession ? $student->academicSession->start_year.'-'.$student->academicSession->end_year : '—' }}</td>
                            <td class="p-3 font-mono">{{ $student->student_code ?? '—' }}</td>
                            <td class="p-3">
                                <div class="flex flex-wrap gap-3">
                                    @if ($student->student_code)
                                        <a href="{{ route('admissions.id-cards', ['ids' => $student->id]) }}" target="_blank" rel="noopener" class="underline underline-offset-4">ID card</a>
                                        <button type="button" wire:click="regenerate({{ $student->id }})" wire:confirm="Issue a new ID for this student? The old ID will be retired and never reused." class="cursor-pointer underline underline-offset-4">Regenerate</button>
                                    @else
                                        <button type="button" wire:click="generate({{ $student->id }})" class="cursor-pointer underline underline-offset-4">Generate</button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="p-3 text-gray-600">No students match the filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $students->links() }}
    </section>

    @if ($histories->isNotEmpty())
        <section class="flex flex-col gap-2 rounded border border-gray-300 p-4 sm:p-6" aria-labelledby="id-history-heading">
            <h2 id="id-history-heading" class="text-xl font-semibold">Recent ID activity</h2>
            <ul class="flex flex-col gap-1 text-sm text-gray-600">
                @foreach ($histories as $history)
                    <li wire:key="id-history-{{ $history->id }}">{{ $history->created_at?->format('d M Y H:i') }} — {{ $history->student?->fullName() }} ({{ $history->student?->admission_no }}): {{ $history->old_code ? $history->old_code.' → ' : '' }}<span class="font-mono">{{ $history->new_code }}</span></li>
                @endforeach
            </ul>
        </section>
    @endif
</div>
