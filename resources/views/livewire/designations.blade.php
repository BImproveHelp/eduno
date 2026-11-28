<div class="flex w-full flex-col gap-6">
    <p class="text-gray-600">Manage designations for your employees.</p>
    @if ($notice)
        <p role="status" class="rounded border border-gray-300 p-4 text-sm text-gray-600">{{ $notice }}</p>
    @endif
    @if ($actionError)
        <p role="alert" class="rounded border border-red-600 p-4 text-sm text-red-600">{{ $actionError }}</p>
    @endif

    @if (! $showBin)
        <form wire:submit="save" novalidate class="flex flex-col gap-4 rounded border border-gray-300 p-4 sm:p-6">
            <h2 class="text-xl font-semibold">{{ $editingId ? 'Edit designation' : 'Add designation' }}</h2>
            <p class="text-sm text-gray-600">Fields marked * are required.</p>
            <div class="grid gap-4 md:grid-cols-2">
                @foreach (['designation_code' => 'Designation code', 'designation_name' => 'Designation name'] as $field => $label)
                    <div wire:key="designation-{{ $field }}">
                        <label for="designation-{{ $field }}" class="mb-1 block text-sm text-gray-600">{{ $label }} <span aria-hidden="true">*</span></label>
                        <input id="designation-{{ $field }}" type="text" wire:model="form.{{ $field }}" maxlength="{{ $field === 'designation_code' ? 50 : 255 }}" required
                            aria-describedby="designation-{{ $field }}-error" @error('form.'.$field) aria-invalid="true" @enderror
                            class="w-full rounded border border-gray-300 p-2 aria-invalid:border-red-600">
                        <p id="designation-{{ $field }}-error" role="alert" class="mt-1 text-xs text-red-600">@error('form.'.$field){{ $message }}@enderror</p>
                    </div>
                @endforeach
                <div class="md:col-span-2">
                    <label for="designation-description" class="mb-1 block text-sm text-gray-600">Description</label>
                    <textarea id="designation-description" wire:model="form.description" maxlength="5000" rows="3" aria-describedby="designation-description-error" @error('form.description') aria-invalid="true" @enderror class="w-full rounded border border-gray-300 p-2 aria-invalid:border-red-600"></textarea>
                    <p id="designation-description-error" role="alert" class="mt-1 text-xs text-red-600">@error('form.description'){{ $message }}@enderror</p>
                </div>
                <div class="md:col-span-2">
                    <label for="designation-status" class="inline-flex cursor-pointer items-center gap-3 text-sm text-gray-600">
                        <input id="designation-status" type="checkbox" role="switch" wire:model="form.status" aria-describedby="designation-status-error" @error('form.status') aria-invalid="true" @enderror class="peer sr-only">
                        <span aria-hidden="true" class="relative h-6 w-11 rounded-full bg-gray-300 peer-checked:bg-gray-600 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-gray-500 after:absolute after:top-1 after:left-1 after:size-4 after:rounded-full after:bg-white after:transition-transform peer-checked:after:translate-x-5"></span>
                        Active
                    </label>
                    <p id="designation-status-error" role="alert" class="mt-1 text-xs text-red-600">@error('form.status'){{ $message }}@enderror</p>
                </div>
            </div>
            <div class="flex flex-wrap justify-end gap-4">
                @if ($editingId)
                    <button type="button" wire:click="cancelEdit" class="cursor-pointer text-sm underline underline-offset-4">Cancel</button>
                @endif
                <button type="submit" wire:loading.attr="disabled" class="cursor-pointer rounded border border-gray-300 bg-gray-100 p-2 hover:bg-gray-200 disabled:opacity-50">{{ $editingId ? 'Save changes' : 'Add designation' }}</button>
            </div>
        </form>
    @endif

    <section class="min-w-0 rounded border border-gray-300 p-4 sm:p-6">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-4">
            <h2 class="text-xl font-semibold">{{ $showBin ? 'Designation bin' : 'Designations' }}</h2>
            <div class="flex gap-3">
                <button type="button" wire:click="showList(false)" class="cursor-pointer text-sm underline underline-offset-4">Designations</button>
                <button type="button" wire:click="showList(true)" class="cursor-pointer text-sm underline underline-offset-4">Bin</button>
            </div>
        </div>
        <label for="designation-search" class="mb-1 block text-sm text-gray-600">Search designations</label>
        <input id="designation-search" type="search" wire:model.live.debounce.400ms="search" maxlength="100" class="mb-4 w-full rounded border border-gray-300 p-2">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead><tr class="border-b border-gray-300"><th class="p-2">Code</th><th class="p-2">Designation</th><th class="p-2">Status</th><th class="p-2">Actions</th></tr></thead>
                <tbody>
                    @forelse ($designations as $designation)
                        <tr wire:key="designation-row-{{ $designation['id'] }}" class="border-b border-gray-200">
                            <td class="p-2">{{ $designation['designation_code'] }}</td>
                            <td class="p-2">{{ $designation['designation_name'] }}</td>
                            <td class="p-2">{{ $designation['status'] ? 'Active' : 'Inactive' }}</td>
                            <td class="p-2">
                                <div class="flex flex-wrap gap-3">
                                    @if ($showBin)
                                        <button type="button" wire:click="restore({{ $designation['id'] }})" class="cursor-pointer underline underline-offset-4">Restore</button>
                                        <button type="button" wire:click="permanentlyDelete({{ $designation['id'] }})" wire:confirm="Permanently delete this designation? This cannot be undone." class="cursor-pointer underline underline-offset-4">Delete permanently</button>
                                    @else
                                        <button type="button" wire:click="edit({{ $designation['id'] }})" class="cursor-pointer underline underline-offset-4">Edit</button>
                                        <button type="button" wire:click="moveToBin({{ $designation['id'] }})" wire:confirm="Move this designation to the bin?" class="cursor-pointer underline underline-offset-4">Move to bin</button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="p-4 text-gray-600">No designations found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $designations->links() }}</div>
    </section>
</div>
