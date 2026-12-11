<div class="flex flex-col gap-6">
    <p class="text-gray-600">Create the hostel's floors. Add rooms and beds to a floor from <a href="{{ route('hostel.rooms') }}" class="underline">Rooms &amp; Beds</a>.</p>
    @if ($notice)
        <p role="status" class="rounded border border-green-200 bg-green-50 p-3 text-green-900">{{ $notice }}</p>
    @endif
    @if ($actionError)
        <p role="alert" class="rounded border border-red-200 bg-red-50 p-3 text-red-900">{{ $actionError }}</p>
    @endif

    <form wire:submit="save" novalidate class="flex flex-col gap-4 rounded border border-gray-300 p-4 sm:p-6">
        <h2 class="flex items-center gap-2 text-xl font-semibold"><x-icon name="layers" />{{ $editingId ? 'Edit floor' : 'Add floor' }}</h2>
        <div class="grid gap-4 md:grid-cols-2">
            <x-field id="floor-name" label="Floor name" model="form.name" maxlength="60" required />
            <x-field id="floor-level" label="Level" model="form.level" type="number" min="-5" max="200" step="1" hint="0 for ground, 1 for first, -1 for basement. Floors are stacked by level." required />
        </div>
        <div class="flex flex-wrap justify-end gap-3">
            @if ($editingId)
                <button type="button" wire:click="cancel" class="cursor-pointer rounded border border-gray-300 px-4 py-2 hover:bg-gray-100">Cancel</button>
            @endif
            <button type="submit" wire:loading.attr="disabled" wire:target="save" class="inline-flex cursor-pointer items-center gap-2 rounded bg-gray-900 px-4 py-2 text-white hover:bg-gray-700 disabled:opacity-50">
                <x-icon name="check" size="size-4" />{{ $editingId ? 'Update floor' : 'Add floor' }}
            </button>
        </div>
    </form>

    <section class="flex flex-col gap-4 rounded border border-gray-300 p-4 sm:p-6" aria-labelledby="floors-heading">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <h2 id="floors-heading" class="text-xl font-semibold">Floors</h2>
            <div class="relative w-full sm:w-64">
                <label for="floor-search" class="sr-only">Search floors</label>
                <span class="pointer-events-none absolute inset-y-0 left-2 flex items-center text-gray-400" aria-hidden="true"><x-icon name="search" size="size-4" /></span>
                <input id="floor-search" type="search" wire:model.live.debounce.300ms="search" maxlength="100" placeholder="Search floors" class="w-full rounded border border-gray-300 p-2 pl-8">
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead class="border-b border-gray-300 text-sm text-gray-600">
                    <tr><th class="p-3" scope="col">Level</th><th class="p-3" scope="col">Floor</th><th class="p-3" scope="col">Rooms</th><th class="p-3" scope="col">Beds</th><th class="p-3" scope="col">Available</th><th class="p-3" scope="col"><span class="sr-only">Actions</span></th></tr>
                </thead>
                <tbody>
                    @forelse ($floors as $floor)
                        <tr wire:key="floor-{{ $floor->id }}" class="border-b border-gray-200 hover:bg-gray-50">
                            <td class="p-3 tabular-nums">{{ $floor->level }}</td>
                            <td class="p-3 font-medium">{{ $floor->name }}</td>
                            <td class="p-3 tabular-nums">{{ $floor->rooms_count }}</td>
                            <td class="p-3 tabular-nums">{{ $floor->beds_count }}</td>
                            <td class="p-3 tabular-nums">{{ $floor->beds_count - $floor->occupied_beds_count }}</td>
                            <td class="p-3">
                                <div class="flex justify-end gap-2">
                                    <button type="button" wire:click="edit({{ $floor->id }})" class="cursor-pointer rounded border border-gray-300 px-3 py-1 text-sm hover:bg-gray-100">Edit<span class="sr-only"> {{ $floor->name }}</span></button>
                                    <button type="button" wire:click="delete({{ $floor->id }})" wire:confirm="Delete {{ $floor->name }}?" class="cursor-pointer rounded border border-red-200 px-3 py-1 text-sm text-red-700 hover:bg-red-50">Delete<span class="sr-only"> {{ $floor->name }}</span></button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="p-3 text-gray-600">No floors found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $floors->links() }}
    </section>
</div>
