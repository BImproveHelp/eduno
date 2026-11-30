<div class="flex w-full flex-col gap-6">
    @if ($notice)
        <p role="status" class="rounded border border-gray-300 p-4 text-sm text-gray-600">{{ $notice }}</p>
    @endif
    @if ($actionError)
        <p role="alert" class="rounded border border-red-600 p-4 text-sm text-red-600">{{ $actionError }}</p>
    @endif

    <form wire:submit="save" novalidate class="flex flex-col gap-4 rounded border border-gray-300 p-4 sm:p-6">
        <h2 class="text-xl font-semibold">{{ $editingId ? 'Edit' : 'Add' }} {{ $label }}</h2>
        <p class="text-sm text-gray-600">Fields marked * are required.</p>
        <div class="grid gap-4 md:grid-cols-2">
            @foreach ($formParents as $field => $parent)
                <div wire:key="class-management-field-{{ $field }}">
                    <label for="setup-{{ $field }}" class="mb-1 block text-sm text-gray-600">
                        {{ $parent['label'] }} <span aria-hidden="true">*</span>
                    </label>
                    <select id="setup-{{ $field }}" wire:model="form.{{ $field }}" required aria-describedby="setup-{{ $field }}-error"
                        @error('form.'.$field) aria-invalid="true" @enderror class="w-full rounded border border-gray-300 p-2 aria-invalid:border-red-600">
                        <option value="">Select {{ strtolower($parent['label']) }}</option>
                        @foreach ($parent['options'] as $id => $option)
                            <option value="{{ $id }}" wire:key="setup-{{ $field }}-{{ $id }}">{{ $option }}</option>
                        @endforeach
                    </select>
                    <p id="setup-{{ $field }}-error" role="alert" class="mt-1 text-xs text-red-600">@error('form.'.$field){{ $message }}@enderror</p>
                    @if (empty($parent['options']))
                        <p class="mt-1 text-xs text-gray-600">No {{ strtolower($parent['label']) }} available. <a href="{{ route($parent['route']) }}" class="underline underline-offset-4">Add one first</a>.</p>
                    @endif
                </div>
            @endforeach
            @if ($isSemester)
                <div>
                    <label for="setup-number" class="mb-1 block text-sm text-gray-600">Semester number <span aria-hidden="true">*</span></label>
                    <input id="setup-number" type="number" min="1" step="1" required wire:model="form.number"
                        aria-describedby="setup-number-hint setup-number-error" @error('form.number') aria-invalid="true" @enderror
                        class="w-full rounded border border-gray-300 p-2 aria-invalid:border-red-600">
                    <p id="setup-number-hint" class="mt-1 text-xs text-gray-600">Use a number within the selected course's total semesters.</p>
                    <p id="setup-number-error" role="alert" class="mt-1 text-xs text-red-600">@error('form.number'){{ $message }}@enderror</p>
                </div>
            @endif
            <div>
                <label for="setup-name" class="mb-1 block text-sm text-gray-600">
                    {{ ucfirst($label) }} name @if (! $isSemester)<span aria-hidden="true">*</span>@endif
                </label>
                <input id="setup-name" type="text" maxlength="120" wire:model="form.name" @required(! $isSemester)
                    aria-describedby="setup-name-error" @error('form.name') aria-invalid="true" @enderror
                    class="w-full rounded border border-gray-300 p-2 aria-invalid:border-red-600">
                <p id="setup-name-error" role="alert" class="mt-1 text-xs text-red-600">@error('form.name'){{ $message }}@enderror</p>
            </div>
        </div>
        <div class="flex flex-wrap justify-end gap-4">
            @if ($editingId)
                <button type="button" wire:click="cancelEdit" class="cursor-pointer text-sm underline underline-offset-4">Cancel</button>
            @endif
            <button type="submit" wire:loading.attr="disabled" wire:target="save" class="w-full cursor-pointer rounded border border-gray-300 bg-gray-100 p-2 hover:bg-gray-200 disabled:opacity-50 sm:w-auto">
                {{ $editingId ? 'Save changes' : 'Add '.$label }}
            </button>
        </div>
    </form>

    <section class="flex min-w-0 flex-col gap-4 rounded border border-gray-300 p-4 sm:p-6" aria-labelledby="setup-list-heading">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <h2 id="setup-list-heading" class="text-xl font-semibold">{{ $title }}</h2>
            <div class="w-full sm:w-64">
                <label for="setup-search" class="mb-1 block text-sm text-gray-600">{{ $isSemester ? 'Search by number or name' : 'Search by name' }}</label>
                <input id="setup-search" type="search" maxlength="120" wire:model.live.debounce.300ms="search" class="w-full rounded border border-gray-300 p-2">
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-gray-300 text-gray-600">
                    <tr>
                        @if ($isSemester)<th scope="col" class="p-3">Number</th>@endif
                        <th scope="col" class="p-3">Name</th>
                        @foreach ($formParents as $parent)
                            <th scope="col" class="p-3">{{ $parent['label'] }}</th>
                        @endforeach
                        <th scope="col" class="p-3">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($records as $record)
                        <tr wire:key="class-management-row-{{ $record['id'] }}" class="border-b border-gray-300">
                            @if ($isSemester)<td class="p-3">{{ $record['number'] }}</td>@endif
                            <td class="p-3">{{ $record['name'] ?? 'Not set' }}</td>
                            @foreach ($record['parents'] as $parent)
                                <td class="p-3">{{ $parent }}</td>
                            @endforeach
                            <td class="p-3">
                                <div class="flex flex-wrap gap-3">
                                    <button type="button" wire:click="edit({{ $record['id'] }})" class="cursor-pointer underline underline-offset-4">Edit</button>
                                    <button type="button" wire:click="delete({{ $record['id'] }})" wire:confirm="Delete this {{ $label }}? This cannot be undone." class="cursor-pointer underline underline-offset-4">Delete</button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ count($formParents) + ($isSemester ? 3 : 2) }}" class="p-3 text-gray-600">No {{ strtolower($title) }} found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $records->links() }}
    </section>
</div>
