<div class="flex flex-col gap-6">
    <p class="text-gray-600">Set up classrooms and labs for timetable allocation. Weekly room usage will be available when routines are implemented.</p>
    @if ($notice)
        <p role="status" class="rounded border border-gray-300 p-3">{{ $notice }}</p>
    @endif
    <form wire:submit="save" novalidate class="flex flex-col gap-4 rounded border border-gray-300 p-4 sm:p-6">
        <h2 class="text-xl font-semibold">{{ $editingId ? 'Edit room' : 'Add room' }}</h2>
        <div class="grid gap-4 md:grid-cols-2">
            <x-field id="room-code" label="Room code" model="form.code" maxlength="50" required />
            <x-field id="room-name" label="Room name" model="form.name" maxlength="120" required />
            <x-field id="room-type" label="Room type" model="form.type" :options="['classroom' => 'Classroom', 'lab' => 'Lab']" required />
            <x-field id="room-capacity" label="Capacity" model="form.capacity" type="number" min="1" max="100000" />
        </div>
        <label class="flex items-center gap-3">
            <input type="checkbox" role="switch" wire:model="form.active" class="peer sr-only">
            <span class="relative h-6 w-11 rounded-full bg-gray-300 after:absolute after:start-1 after:top-1 after:size-4 after:rounded-full after:bg-white after:transition-transform peer-checked:bg-gray-600 peer-checked:after:translate-x-5 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-gray-500"></span>
            <span>Active</span>
        </label>
        @error('form.active') <p role="alert" class="text-xs text-red-600">{{ $message }}</p> @enderror
        <div class="flex flex-wrap justify-end gap-4">
            @if ($editingId)
                <button type="button" wire:click="cancel" class="cursor-pointer rounded border border-gray-300 p-2 hover:bg-gray-100">Cancel</button>
            @endif
            <button type="submit" wire:loading.attr="disabled" wire:target="save" class="cursor-pointer rounded border border-gray-300 bg-gray-100 p-2 hover:bg-gray-200 disabled:opacity-50">{{ $editingId ? 'Update room' : 'Add room' }}</button>
        </div>
    </form>
    <section class="flex flex-col gap-4 rounded border border-gray-300 p-4 sm:p-6" aria-labelledby="rooms-heading">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <h2 id="rooms-heading" class="text-xl font-semibold">Rooms</h2>
            <div class="w-full sm:w-64">
                <label for="room-search" class="mb-1 block text-sm text-gray-600">Search by name or code</label>
                <input id="room-search" type="search" wire:model.live.debounce.300ms="search" class="w-full rounded border border-gray-300 p-2">
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-gray-300 text-gray-600"><tr><th class="p-3" scope="col">Code</th><th class="p-3" scope="col">Name</th><th class="p-3" scope="col">Type</th><th class="p-3" scope="col">Capacity</th><th class="p-3" scope="col">Status</th><th class="p-3" scope="col">Action</th></tr></thead>
                <tbody>
                    @forelse ($rooms as $room)
                        <tr wire:key="room-{{ $room->id }}" class="border-b border-gray-300">
                            <td class="p-3">{{ $room->code }}</td><td class="p-3">{{ $room->name }}</td><td class="p-3">{{ ucfirst($room->type) }}</td><td class="p-3">{{ $room->capacity ?? '—' }}</td><td class="p-3">{{ $room->active ? 'Active' : 'Inactive' }}</td>
                            <td class="p-3"><button type="button" wire:click="edit({{ $room->id }})" class="cursor-pointer underline">Edit<span class="sr-only"> {{ $room->name }}</span></button></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="p-3 text-gray-600">No rooms found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $rooms->links() }}
    </section>
</div>
