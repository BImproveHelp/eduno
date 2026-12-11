<div class="flex flex-col gap-6">
    <p class="text-gray-600">See bed availability floor by floor and find any student by name, phone, room or bed.</p>

    @php
        $totalBeds = $floors->sum('beds_count');
        $occupied = $floors->sum('occupied_beds_count');
    @endphp
    <section aria-labelledby="summary-heading" class="flex flex-col gap-4">
        <h2 id="summary-heading" class="sr-only">Summary</h2>
        <dl class="grid gap-4 sm:grid-cols-3">
            @foreach ([['Total beds', $totalBeds, 'bed'], ['Occupied', $occupied, 'users'], ['Available', $totalBeds - $occupied, 'check']] as [$label, $value, $icon])
                <div class="flex items-center gap-3 rounded border border-gray-300 p-4 transition hover:-translate-y-0.5 hover:shadow-sm motion-reduce:transition-none motion-reduce:hover:translate-y-0">
                    <span class="rounded bg-gray-100 p-2 text-gray-700"><x-icon :name="$icon" /></span>
                    <div><dt class="text-sm text-gray-600">{{ $label }}</dt><dd class="text-2xl font-semibold">{{ $value }}</dd></div>
                </div>
            @endforeach
        </dl>
        @if ($floors->isNotEmpty())
            <div class="overflow-x-auto rounded border border-gray-300">
                <table class="w-full text-left">
                    <caption class="border-b border-gray-300 p-3 text-left font-semibold">Beds by floor</caption>
                    <thead class="border-b border-gray-300 text-sm text-gray-600">
                        <tr><th class="p-3" scope="col">Floor</th><th class="p-3" scope="col">Rooms</th><th class="p-3" scope="col">Beds</th><th class="p-3" scope="col">Occupied</th><th class="p-3" scope="col">Available</th><th class="p-3" scope="col">Occupancy</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($floors as $item)
                            @php $rate = $item->beds_count ? round($item->occupied_beds_count / $item->beds_count * 100) : 0; @endphp
                            <tr wire:key="summary-{{ $item->id }}" class="border-b border-gray-200 last:border-0 hover:bg-gray-50">
                                <th class="p-3 font-medium" scope="row">{{ $item->name }}</th>
                                <td class="p-3">{{ $item->rooms_count }}</td>
                                <td class="p-3">{{ $item->beds_count }}</td>
                                <td class="p-3">{{ $item->occupied_beds_count }}</td>
                                <td class="p-3 font-medium text-green-800">{{ $item->beds_count - $item->occupied_beds_count }}</td>
                                <td class="p-3">
                                    <div class="flex items-center gap-2">
                                        <span class="h-2 w-24 overflow-hidden rounded bg-gray-200" aria-hidden="true"><span class="block h-full bg-gray-900" style="width: {{ $rate }}%"></span></span>
                                        <span class="text-sm">{{ $rate }}%</span>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section aria-labelledby="report-heading" class="flex flex-col gap-4 rounded border border-gray-300 p-4 sm:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 id="report-heading" class="flex items-center gap-2 text-xl font-semibold"><x-icon name="chart" />Hostel report</h2>
            <div class="flex rounded border border-gray-300 p-0.5" role="group" aria-label="Report type">
                @foreach (\App\Livewire\HostelReport::TABS as $key => $label)
                    <button type="button" wire:click="$set('tab', '{{ $key }}')" aria-pressed="{{ $tab === $key ? 'true' : 'false' }}"
                        @class(['cursor-pointer rounded px-3 py-1.5 text-sm', 'bg-gray-900 text-white' => $tab === $key, 'hover:bg-gray-100' => $tab !== $key])>{{ $label }}</button>
                @endforeach
            </div>
        </div>

        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-[minmax(0,2fr)_repeat(3,minmax(0,1fr))_auto]">
            <div class="relative">
                <label for="report-search" class="sr-only">Search</label>
                <span class="pointer-events-none absolute inset-y-0 left-2 flex items-center text-gray-400" aria-hidden="true"><x-icon name="search" size="size-4" /></span>
                <input id="report-search" type="search" wire:model.live.debounce.300ms="search" maxlength="100" placeholder="Name, phone, room or bed" class="w-full rounded border border-gray-300 p-2 pl-8">
            </div>
            <div>
                <label for="report-floor" class="sr-only">Floor</label>
                <select id="report-floor" wire:model.live="floor" class="w-full rounded border border-gray-300 p-2">
                    <option value="">All floors</option>
                    @foreach ($floors as $item)
                        <option value="{{ $item->id }}">{{ $item->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="report-status" class="sr-only">Status</label>
                <select id="report-status" wire:model.live="status" class="w-full rounded border border-gray-300 p-2">
                    <option value="">Any status</option>
                    @foreach ($statuses as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="report-gender" class="sr-only">Gender</label>
                <select id="report-gender" wire:model.live="gender" class="w-full rounded border border-gray-300 p-2">
                    <option value="">Any gender</option>
                    @foreach (\App\Models\HostelResident::GENDERS as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <button type="button" wire:click="clearFilters" class="cursor-pointer rounded border border-gray-300 px-3 py-2 text-sm hover:bg-gray-100">Clear</button>
        </div>

        <div class="overflow-x-auto" wire:loading.class="opacity-60">
            <table class="w-full text-left">
                @if ($tab === 'beds')
                    <thead class="border-b border-gray-300 text-sm text-gray-600">
                        <tr><th class="p-3" scope="col">Floor</th><th class="p-3" scope="col">Room</th><th class="p-3" scope="col">Bed</th><th class="p-3" scope="col">Price</th><th class="p-3" scope="col">Status</th><th class="p-3" scope="col">Student</th><th class="p-3" scope="col">Phone</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($rows as $row)
                            <tr wire:key="report-bed-{{ $row->id }}" class="border-b border-gray-200 hover:bg-gray-50">
                                <td class="p-3">{{ $row->room->floor->name }}</td>
                                <td class="p-3">{{ $row->room->room_number }}</td>
                                <td class="p-3 font-medium"><a href="{{ route('hostel.layout', ['floor' => $row->room->hostel_floor_id, 'bed' => $row->id]) }}" class="underline-offset-4 hover:underline">{{ $row->bed_number }}</a></td>
                                <td class="p-3">₹{{ number_format((float) $row->price, 2) }}</td>
                                <td class="p-3">
                                    @if ($row->resident)
                                        <span class="rounded bg-gray-900 px-2 py-0.5 text-sm text-white">Occupied</span>
                                    @else
                                        <span class="rounded border border-green-600 bg-green-50 px-2 py-0.5 text-sm text-green-800">Available</span>
                                    @endif
                                </td>
                                <td class="p-3">{{ $row->resident?->name ?? '—' }}</td>
                                <td class="p-3">{{ $row->resident?->phone ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="p-3 text-gray-600">No beds match these filters.</td></tr>
                        @endforelse
                    </tbody>
                @else
                    <thead class="border-b border-gray-300 text-sm text-gray-600">
                        <tr><th class="p-3" scope="col">Student</th><th class="p-3" scope="col">Studying / doing</th><th class="p-3" scope="col">Gender</th><th class="p-3" scope="col">Phone</th><th class="p-3" scope="col">Guardian</th><th class="p-3" scope="col">Floor · Room · Bed</th><th class="p-3" scope="col">Status</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($rows as $row)
                            <tr wire:key="report-resident-{{ $row->id }}" class="border-b border-gray-200 hover:bg-gray-50">
                                <td class="p-3 font-medium">{{ $row->name }}@if ($row->age)<span class="block text-sm font-normal text-gray-600">{{ $row->age }} years</span>@endif</td>
                                <td class="p-3">{{ $row->occupation }}</td>
                                <td class="p-3">{{ \App\Models\HostelResident::GENDERS[$row->gender] ?? $row->gender }}</td>
                                <td class="p-3">{{ $row->phone }}</td>
                                <td class="p-3">{{ $row->guardian_name ?? '—' }}@if ($row->guardian_phone)<span class="block text-sm text-gray-600">{{ $row->guardian_phone }}</span>@endif</td>
                                <td class="p-3">{{ $row->bed ? $row->bed->room->floor->name.' · '.$row->bed->room->room_number.' · '.$row->bed->bed_number : 'Bed removed' }}</td>
                                <td class="p-3">
                                    @if ($row->occupied_bed_id)
                                        <span class="rounded bg-gray-900 px-2 py-0.5 text-sm text-white">Staying since {{ $row->allocated_at->format('j M Y') }}</span>
                                    @else
                                        <span class="rounded border border-gray-300 px-2 py-0.5 text-sm text-gray-700">Vacated {{ $row->vacated_at?->format('j M Y') }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="p-3 text-gray-600">No students match these filters.</td></tr>
                        @endforelse
                    </tbody>
                @endif
            </table>
        </div>
        {{ $rows->links() }}
    </section>
</div>
