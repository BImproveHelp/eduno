<div class="flex flex-col gap-6">
    <p class="text-gray-600">Add rooms to a floor and give every bed its own number and price.</p>
    @if ($notice)
        <p role="status" class="rounded border border-green-200 bg-green-50 p-3 text-green-900">{{ $notice }}</p>
    @endif
    @if ($actionError)
        <p role="alert" class="rounded border border-red-200 bg-red-50 p-3 text-red-900">{{ $actionError }}</p>
    @endif

    @if ($floors === [] && ! $editingId)
        <p class="rounded border border-gray-300 p-4">Create a floor before adding rooms. <a href="{{ route('hostel.floors') }}" class="font-medium underline">Add a floor</a></p>
    @else
        <form wire:submit="save" novalidate class="flex flex-col gap-4 rounded border border-gray-300 p-4 sm:p-6">
            <h2 class="flex items-center gap-2 text-xl font-semibold"><x-icon name="door" />{{ $editingId ? 'Edit room' : 'Add room' }}</h2>
            <div class="grid gap-4 md:grid-cols-2">
                <x-field id="room-floor" label="Floor" model="form.floor_id" :options="$floors" required />
                <x-field id="room-number" label="Room number" model="form.room_number" maxlength="20" required />
            </div>

            <fieldset class="flex flex-col gap-3">
                <legend class="mb-2 flex items-center gap-2 font-medium"><x-icon name="bed" size="size-4" />Beds in this room</legend>
                @error('form.beds') <p role="alert" class="text-sm text-red-600">{{ $message }}</p> @enderror
                @foreach ($form['beds'] as $index => $bed)
                    <div wire:key="bed-row-{{ $bed['id'] ?? 'new-'.$index }}" class="grid items-start gap-3 rounded border border-gray-200 bg-gray-50 p-3 sm:grid-cols-[1fr_1fr_auto]">
                        <x-field id="bed-{{ $index }}-number" label="Bed number" model="form.beds.{{ $index }}.bed_number" maxlength="20" required />
                        <x-field id="bed-{{ $index }}-price" label="Price (₹)" model="form.beds.{{ $index }}.price" type="number" min="0" step="0.01" inputmode="decimal" required />
                        <button type="button" wire:click="removeBed({{ $index }})" @disabled(count($form['beds']) === 1)
                            class="mt-6 inline-flex cursor-pointer items-center justify-center gap-1 rounded border border-gray-300 bg-white px-3 py-2 text-sm hover:bg-gray-100 disabled:cursor-not-allowed disabled:opacity-40">
                            Remove<span class="sr-only"> bed {{ $index + 1 }}</span>
                        </button>
                    </div>
                @endforeach
                @if (count($form['beds']) < \App\Livewire\HostelRooms::MAX_BEDS)
                    <button type="button" wire:click="addBed" class="inline-flex w-fit cursor-pointer items-center gap-2 rounded border border-dashed border-gray-400 px-3 py-2 text-sm hover:bg-gray-50">
                        <span aria-hidden="true">+</span> Add another bed
                    </button>
                @endif
            </fieldset>

            <div class="flex flex-wrap justify-end gap-3">
                @if ($editingId)
                    <button type="button" wire:click="cancel" class="cursor-pointer rounded border border-gray-300 px-4 py-2 hover:bg-gray-100">Cancel</button>
                @endif
                <button type="submit" wire:loading.attr="disabled" wire:target="save" class="inline-flex cursor-pointer items-center gap-2 rounded bg-gray-900 px-4 py-2 text-white hover:bg-gray-700 disabled:opacity-50">
                    <x-icon name="check" size="size-4" />{{ $editingId ? 'Update room' : 'Add room' }}
                </button>
            </div>
        </form>
    @endif

    <section class="flex flex-col gap-4 rounded border border-gray-300 p-4 sm:p-6" aria-labelledby="rooms-heading">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <h2 id="rooms-heading" class="text-xl font-semibold">Rooms</h2>
            <div class="flex w-full flex-wrap gap-3 sm:w-auto">
                <div>
                    <label for="room-floor-filter" class="sr-only">Filter by floor</label>
                    <select id="room-floor-filter" wire:model.live="floorFilter" class="rounded border border-gray-300 p-2">
                        <option value="">All floors</option>
                        @foreach ($floors as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="relative min-w-0 flex-1 sm:w-64">
                    <label for="room-search" class="sr-only">Search room or bed number</label>
                    <span class="pointer-events-none absolute inset-y-0 left-2 flex items-center text-gray-400" aria-hidden="true"><x-icon name="search" size="size-4" /></span>
                    <input id="room-search" type="search" wire:model.live.debounce.300ms="search" maxlength="100" placeholder="Room or bed number" class="w-full rounded border border-gray-300 p-2 pl-8">
                </div>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead class="border-b border-gray-300 text-sm text-gray-600">
                    <tr><th class="p-3" scope="col">Room</th><th class="p-3" scope="col">Floor</th><th class="p-3" scope="col">Beds</th><th class="p-3" scope="col"><span class="sr-only">Actions</span></th></tr>
                </thead>
                <tbody>
                    @forelse ($rooms as $room)
                        <tr wire:key="room-{{ $room->id }}" class="border-b border-gray-200 align-top hover:bg-gray-50">
                            <td class="p-3 font-medium">{{ $room->room_number }}</td>
                            <td class="p-3">{{ $room->floor->name }}</td>
                            <td class="p-3">
                                <ul class="flex flex-wrap gap-1.5">
                                    @foreach ($room->beds as $bed)
                                        <li @class(['inline-flex items-center gap-1 rounded border px-2 py-0.5 text-sm', 'border-gray-300 bg-gray-100 text-gray-700' => $bed->resident_exists, 'border-green-200 bg-green-50 text-green-800' => ! $bed->resident_exists])>
                                            {{ $bed->bed_number }} · ₹{{ number_format((float) $bed->price, 2) }}
                                            <span class="sr-only">{{ $bed->resident_exists ? 'occupied' : 'available' }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </td>
                            <td class="p-3">
                                <div class="flex justify-end gap-2">
                                    <button type="button" wire:click="edit({{ $room->id }})" class="cursor-pointer rounded border border-gray-300 px-3 py-1 text-sm hover:bg-gray-100">Edit<span class="sr-only"> room {{ $room->room_number }}</span></button>
                                    <button type="button" wire:click="delete({{ $room->id }})" wire:confirm="Delete room {{ $room->room_number }} and its beds?" class="cursor-pointer rounded border border-red-200 px-3 py-1 text-sm text-red-700 hover:bg-red-50">Delete<span class="sr-only"> room {{ $room->room_number }}</span></button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="p-3 text-gray-600">No rooms found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <p class="flex flex-wrap gap-4 text-sm text-gray-600">
            <span class="inline-flex items-center gap-1.5"><span class="size-3 rounded border border-green-200 bg-green-50" aria-hidden="true"></span>Available</span>
            <span class="inline-flex items-center gap-1.5"><span class="size-3 rounded border border-gray-300 bg-gray-100" aria-hidden="true"></span>Occupied</span>
        </p>
        {{ $rooms->links() }}
    </section>
</div>
