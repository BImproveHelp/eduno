@php
    $statuses = collect(\App\Models\AdmissionApplication::STATUSES)->mapWithKeys(fn ($status) => [$status => \Illuminate\Support\Str::headline($status)])->all();
    $tabClass = fn (bool $active) => 'cursor-pointer rounded-t px-4 py-2 text-sm '.($active ? 'bg-gray-200 font-semibold' : 'hover:bg-gray-100');
@endphp
<div class="flex w-full flex-col gap-6" data-admissions>
    <p class="text-gray-600">Fill applications on behalf of students or share the online form link. Submitted applications move to Admission Approval.</p>
    @if ($notice)
        <p role="status" class="rounded border border-gray-300 p-4 text-sm text-gray-600">{{ $notice }}</p>
    @endif
    @if ($actionError)
        <p role="alert" class="rounded border border-red-600 p-4 text-sm text-red-600">{{ $actionError }}</p>
    @endif

    <section aria-labelledby="online-form-heading" class="flex flex-wrap items-center justify-between gap-4 rounded border border-gray-300 p-4">
        <div class="min-w-0">
            <h2 id="online-form-heading" class="font-semibold">Online application form</h2>
            @if ($organisation?->application_slug)
                @php $publicUrl = route('admissions.public', $organisation->application_slug); @endphp
                <p class="mt-1 text-sm break-all text-gray-600">Share this link: <a href="{{ $publicUrl }}" target="_blank" rel="noopener" class="underline underline-offset-4">{{ $publicUrl }}</a></p>
            @endif
        </div>
        <label class="inline-flex cursor-pointer items-center gap-3">
            <input type="checkbox" role="switch" wire:change="toggleAcceptingApplications" @checked($organisation?->accepting_applications) class="peer sr-only">
            <span aria-hidden="true" class="relative h-6 w-11 rounded-full bg-gray-300 peer-checked:bg-gray-600 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-gray-500 after:absolute after:top-1 after:left-1 after:size-4 after:rounded-full after:bg-white after:transition-transform peer-checked:after:translate-x-5"></span>
            <span class="text-sm">Accept online applications</span>
        </label>
    </section>

    <nav aria-label="Application sections" class="flex flex-wrap gap-2 border-b border-gray-300">
        <button type="button" wire:click="showList(false)" @if ($tab === 'list' && ! $showBin) aria-current="page" @endif class="{{ $tabClass($tab === 'list' && ! $showBin) }}">Applications</button>
        <button type="button" wire:click="create" @if ($tab === 'form') aria-current="page" @endif class="{{ $tabClass($tab === 'form') }}">{{ $editingId ? 'Edit application' : 'New application' }}</button>
        <button type="button" wire:click="showList(true)" @if ($tab === 'list' && $showBin) aria-current="page" @endif class="{{ $tabClass($tab === 'list' && $showBin) }}">Bin</button>
    </nav>

    @if ($tab === 'form')
        @include('livewire.admissions.partials.application-form', [
            'public' => false,
            'heading' => $editingApplication ? 'Edit application '.$editingApplication->application_no : 'New application',
            'submitLabel' => $editingApplication && $editingApplication->status !== 'draft' ? 'Save changes' : 'Submit application',
            'canDraft' => ! $editingApplication || $editingApplication->status === 'draft',
            'hasPhoto' => (bool) $editingApplication?->photo_path,
            'photoUrl' => $editingApplication?->photo_path ? route('admissions.files.application-photo', $editingApplication->id) : null,
            'existingDocuments' => $editingApplication?->documents ?? collect(),
        ])
    @endif

    @if ($tab === 'list')
        <section class="flex min-w-0 flex-col gap-4 rounded border border-gray-300 p-4 sm:p-6" aria-labelledby="application-list-heading">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <h2 id="application-list-heading" class="text-xl font-semibold">{{ $showBin ? 'Application bin' : 'Applications' }}</h2>
                <div class="flex flex-wrap items-end gap-4">
                    <div class="w-full sm:w-56">
                        <label for="application-search" class="mb-1 block text-sm text-gray-600">Search name, phone or number</label>
                        <input id="application-search" type="search" maxlength="100" wire:model.live.debounce.300ms="search" class="w-full rounded border border-gray-300 p-2">
                    </div>
                    <div class="w-full sm:w-40">
                        <label for="application-status-filter" class="mb-1 block text-sm text-gray-600">Status</label>
                        <select id="application-status-filter" wire:model.live="statusFilter" class="w-full rounded border border-gray-300 p-2">
                            <option value="">All</option>
                            @foreach ($statuses as $value => $text)<option value="{{ $value }}">{{ $text }}</option>@endforeach
                        </select>
                    </div>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-gray-300 text-gray-600">
                        <tr><th scope="col" class="p-3">Number</th><th scope="col" class="p-3">Student</th><th scope="col" class="p-3">Phone</th><th scope="col" class="p-3">Course</th><th scope="col" class="p-3">Session</th><th scope="col" class="p-3">Channel</th><th scope="col" class="p-3">Status</th><th scope="col" class="p-3">Actions</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($applications as $application)
                            <tr wire:key="application-row-{{ $application->id }}" class="border-b border-gray-300">
                                <td class="p-3">{{ $application->application_no }}</td>
                                <td class="p-3">{{ $application->fullName() }}</td>
                                <td class="p-3">{{ $application->phone }}</td>
                                <td class="p-3">{{ $application->course?->course_name ?? '—' }}</td>
                                <td class="p-3">{{ $application->academicSession ? $application->academicSession->start_year.'-'.$application->academicSession->end_year : '—' }}</td>
                                <td class="p-3">{{ \Illuminate\Support\Str::headline($application->channel) }}</td>
                                <td class="p-3">{{ \Illuminate\Support\Str::headline($application->status) }}</td>
                                <td class="p-3">
                                    <div class="flex flex-wrap gap-3">
                                        @if ($showBin)
                                            <button type="button" wire:click="restore({{ $application->id }})" class="cursor-pointer underline underline-offset-4">Restore</button>
                                            <button type="button" wire:click="permanentlyDelete({{ $application->id }})" wire:confirm="Permanently delete this application and its files? This cannot be undone." class="cursor-pointer underline underline-offset-4">Delete permanently</button>
                                        @else
                                            @if (in_array($application->status, \App\Models\AdmissionApplication::EDITABLE_STATUSES, true))
                                                <button type="button" wire:click="edit({{ $application->id }})" class="cursor-pointer underline underline-offset-4">Edit</button>
                                            @endif
                                            @if ($application->status !== 'registered')
                                                <button type="button" wire:click="moveToBin({{ $application->id }})" wire:confirm="Move this application to the bin?" class="cursor-pointer underline underline-offset-4">Move to bin</button>
                                            @endif
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="p-3 text-gray-600">No applications found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $applications->links() }}
        </section>
    @endif
</div>
