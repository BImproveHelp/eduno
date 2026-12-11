<div class="flex flex-col gap-6" data-hostel>
    <p class="text-gray-600">Pick a floor in the building, then choose a bed on the floor plan to see who is in it or allocate it to a student.</p>

    @if ($floors->isEmpty())
        <p class="rounded border border-gray-300 p-4">There are no floors yet. <a href="{{ route('hostel.floors') }}" class="font-medium underline">Add a floor</a>, then add rooms and beds.</p>
    @else
        <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_24rem]">
            <div class="flex min-w-0 flex-col gap-6">
                <section aria-labelledby="building-heading" class="grid gap-4 rounded border border-gray-300 p-4 sm:p-6 xl:grid-cols-[minmax(0,1fr)_13rem]">
                    <h2 id="building-heading" class="sr-only">Building</h2>
                    <div class="hostel-scene" aria-hidden="true">
                        <div class="hostel-tower">
                            @foreach ($floors as $item)
                                @php $free = $item->beds_count - $item->occupied_beds_count; @endphp
                                <div wire:key="storey-{{ $item->id }}" wire:click="selectFloor({{ $item->id }})"
                                    @class(['hostel-storey', 'is-active' => $floor?->id === $item->id, 'is-ground' => $loop->last])>
                                    <span class="hostel-storey__front">
                                        <span class="hostel-storey__label">
                                            <span class="font-semibold">{{ $item->name }}</span>
                                            <span class="opacity-75">{{ $free }} free</span>
                                        </span>
                                        <span class="hostel-storey__windows">
                                            @for ($i = 0; $i < min($item->beds_count, 12); $i++)
                                                <span @class(['is-taken' => $i < $item->occupied_beds_count])></span>
                                            @endfor
                                        </span>
                                        @if ($loop->last)
                                            <span class="hostel-storey__door"></span>
                                        @endif
                                    </span>
                                    <span class="hostel-storey__side"><span></span><span></span><span></span></span>
                                    <span class="hostel-storey__top"></span>
                                </div>
                            @endforeach
                            <span class="hostel-ground"></span>
                        </div>
                    </div>

                    <div class="flex flex-col gap-2">
                        <p class="text-sm font-medium text-gray-600">Floors</p>
                        <ul class="flex flex-col gap-2">
                            @foreach ($floors as $item)
                                @php $free = $item->beds_count - $item->occupied_beds_count; @endphp
                                <li wire:key="floor-card-{{ $item->id }}">
                                    <button type="button" wire:click="selectFloor({{ $item->id }})" aria-pressed="{{ $floor?->id === $item->id ? 'true' : 'false' }}"
                                        @class([
                                            'flex w-full cursor-pointer items-center justify-between gap-3 rounded border p-3 text-left transition hover:-translate-y-0.5 hover:shadow-sm motion-reduce:transition-none motion-reduce:hover:translate-y-0',
                                            'border-gray-900 bg-gray-900 text-white' => $floor?->id === $item->id,
                                            'border-gray-300 bg-white hover:border-gray-500' => $floor?->id !== $item->id,
                                        ])>
                                        <span class="flex items-center gap-2"><x-icon name="layers" size="size-4" /><span class="font-medium">{{ $item->name }}</span></span>
                                        <span class="text-sm opacity-80">{{ $free }}/{{ $item->beds_count }} free</span>
                                    </button>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </section>

                @if ($floor)
                    <section aria-labelledby="plan-heading" class="flex min-w-0 flex-col gap-4 rounded border border-gray-300 p-4 sm:p-6">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <h2 id="plan-heading" class="flex items-center gap-2 text-xl font-semibold"><x-icon name="layers" />{{ $floor->name }} plan</h2>
                            <p class="flex flex-wrap gap-4 text-sm text-gray-600">
                                <span class="inline-flex items-center gap-1.5"><span class="size-3 rounded border border-green-600 bg-green-50" aria-hidden="true"></span>Available</span>
                                <span class="inline-flex items-center gap-1.5"><span class="size-3 rounded bg-gray-900" aria-hidden="true"></span>Occupied</span>
                            </p>
                        </div>

                        @if ($rooms->isEmpty())
                            <p class="text-gray-600">This floor has no rooms yet. <a href="{{ route('hostel.rooms') }}" class="font-medium underline">Add rooms and beds</a>.</p>
                        @else
                            @php $rows = $rooms->split(2); @endphp
                            <div class="hostel-plan overflow-x-auto">
                                <div class="flex min-w-fit flex-col">
                                    @foreach ($rows as $rowIndex => $row)
                                        <div class="flex items-stretch gap-0">
                                            @foreach ($row as $room)
                                                <article wire:key="plan-room-{{ $room->id }}" aria-label="Room {{ $room->room_number }}"
                                                    @class(['hostel-room', 'hostel-room--top' => $rowIndex === 0, 'hostel-room--bottom' => $rowIndex === 1])>
                                                    <span class="hostel-room__door" aria-hidden="true"></span>
                                                    <p class="mb-2 text-xs font-semibold tracking-wide text-gray-500 uppercase">Room {{ $room->room_number }}</p>
                                                    <ul class="grid grid-cols-2 gap-2">
                                                        @foreach ($room->beds as $item)
                                                            <li wire:key="plan-bed-{{ $item->id }}">
                                                                <button type="button" wire:click="selectBed({{ $item->id }})"
                                                                    aria-label="Bed {{ $item->bed_number }}, {{ $item->resident ? 'occupied by '.$item->resident->name : 'available' }}"
                                                                    aria-pressed="{{ $bed?->id === $item->id ? 'true' : 'false' }}"
                                                                    @class(['hostel-bed', 'is-taken' => $item->resident, 'is-selected' => $bed?->id === $item->id])>
                                                                    <span class="hostel-bed__pillow" aria-hidden="true"></span>
                                                                    <span class="text-xs font-semibold">{{ $item->bed_number }}</span>
                                                                    <span class="max-w-full truncate text-[0.65rem]">{{ $item->resident ? \Illuminate\Support\Str::of($item->resident->name)->before(' ') : 'Free' }}</span>
                                                                </button>
                                                            </li>
                                                        @endforeach
                                                    </ul>
                                                </article>
                                            @endforeach
                                        </div>
                                        @if ($rowIndex === 0)
                                            <div class="hostel-corridor"><span>Corridor</span></div>
                                        @endif
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </section>
                @endif
            </div>

            <aside aria-labelledby="bed-heading" aria-live="polite" class="flex flex-col gap-4 rounded border border-gray-300 p-4 sm:p-6 lg:sticky lg:top-4">
                @if ($notice)
                    <p role="status" class="rounded border border-green-200 bg-green-50 p-3 text-green-900">{{ $notice }}</p>
                @endif
                @if (! $bed)
                    <h2 id="bed-heading" class="flex items-center gap-2 text-xl font-semibold"><x-icon name="bed" />Bed details</h2>
                    <p class="text-gray-600">Select a bed on the floor plan to see its status or allocate it to a student.</p>
                @else
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h2 id="bed-heading" class="flex items-center gap-2 text-xl font-semibold"><x-icon name="bed" />Bed {{ $bed->bed_number }}</h2>
                            <p class="text-sm text-gray-600">Room {{ $bed->room->room_number }} · {{ $bed->room->floor->name }} · ₹{{ number_format((float) $bed->price, 2) }}</p>
                        </div>
                        <button type="button" wire:click="closeBed" class="cursor-pointer rounded border border-gray-300 px-3 py-1 text-sm hover:bg-gray-100">Close</button>
                    </div>

                    @if ($bed->resident)
                        @php $resident = $bed->resident; @endphp
                        <p class="w-fit rounded bg-gray-900 px-2 py-0.5 text-sm text-white">Occupied</p>
                        <div class="flex items-center gap-4">
                            <img src="{{ route('hostel.resident-file', [$resident->id, 'photo']) }}" alt="Photo of {{ $resident->name }}" class="size-20 rounded border border-gray-200 object-cover">
                            <div>
                                <p class="text-lg font-semibold">{{ $resident->name }}</p>
                                <p class="text-gray-600">{{ $resident->occupation }}</p>
                                <p class="text-sm text-gray-600">{{ \App\Models\HostelResident::GENDERS[$resident->gender] ?? $resident->gender }}@if ($resident->age) · {{ $resident->age }} years @endif · Since {{ $resident->allocated_at->format('j M Y') }}</p>
                            </div>
                        </div>
                        <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-2 text-sm">
                            <dt class="text-gray-600">Phone</dt><dd><a href="tel:{{ $resident->phone }}" class="underline">{{ $resident->phone }}</a></dd>
                            <dt class="text-gray-600">Guardian</dt><dd>{{ $resident->guardian_name ?? '—' }}</dd>
                            <dt class="text-gray-600">Guardian phone</dt>
                            <dd>@if ($resident->guardian_phone)<a href="tel:{{ $resident->guardian_phone }}" class="underline">{{ $resident->guardian_phone }}</a>@else — @endif</dd>
                            <dt class="text-gray-600">Address</dt><dd class="whitespace-pre-line">{{ $resident->address }}</dd>
                            <dt class="text-gray-600">Aadhaar</dt><dd>{{ $resident->maskedAadhaar() }} · <a href="{{ route('hostel.resident-file', [$resident->id, 'aadhaar']) }}" target="_blank" rel="noopener" class="underline">View card</a></dd>
                            <dt class="text-gray-600">PAN</dt><dd>{{ $resident->maskedPan() }} · <a href="{{ route('hostel.resident-file', [$resident->id, 'pan']) }}" target="_blank" rel="noopener" class="underline">View card</a></dd>
                        </dl>
                        <button type="button" wire:click="vacate" wire:confirm="Vacate {{ $resident->name }} from bed {{ $bed->bed_number }}?"
                            class="inline-flex w-fit cursor-pointer items-center gap-2 rounded border border-red-200 px-4 py-2 text-red-700 hover:bg-red-50">
                            <x-icon name="logout" size="size-4" />Vacate bed
                        </button>
                    @else
                        <p class="w-fit rounded border border-green-600 bg-green-50 px-2 py-0.5 text-sm text-green-800">Available</p>
                        <form wire:submit="allocate" novalidate class="flex flex-col gap-4">
                            <h3 class="flex items-center gap-2 font-semibold"><x-icon name="user" size="size-4" />Allocate a student</h3>
                            <x-field id="resident-name" label="Full name" model="form.name" maxlength="120" autocomplete="off" required />
                            <x-field id="resident-occupation" label="Studying / currently doing" model="form.occupation" maxlength="150" placeholder="e.g. B.Sc 2nd year" required />
                            <div class="grid grid-cols-[6rem_1fr] items-start gap-4">
                                <x-field id="resident-age" label="Age" model="form.age" type="number" min="5" max="100" inputmode="numeric" live required />
                                <fieldset aria-describedby="resident-gender-error">
                                    <legend class="mb-1 block text-sm text-gray-600">Gender <span aria-hidden="true">*</span></legend>
                                    <div @class(['segmented', 'is-invalid' => $errors->has('form.gender')])>
                                        <span class="segmented__thumb" aria-hidden="true"></span>
                                        @foreach (\App\Models\HostelResident::GENDERS as $value => $label)
                                            <label wire:key="gender-{{ $value }}">
                                                <input type="radio" name="resident-gender" value="{{ $value }}" wire:model="form.gender" class="sr-only">
                                                {{ $label }}
                                            </label>
                                        @endforeach
                                    </div>
                                    <p id="resident-gender-error" role="alert" class="mt-1 text-xs text-red-600">@error('form.gender'){{ $message }}@enderror</p>
                                </fieldset>
                            </div>
                            <x-field id="resident-phone" label="Phone number" model="form.phone" type="tel" maxlength="20" inputmode="tel" autocomplete="off" required />
                            <div class="grid gap-4 sm:grid-cols-2">
                                <x-field id="resident-guardian-name" label="Guardian name" model="form.guardian_name" maxlength="120" autocomplete="off" :required="$guardianRequired" />
                                <x-field id="resident-guardian-phone" label="Guardian phone" model="form.guardian_phone" type="tel" maxlength="20" inputmode="tel" autocomplete="off" :required="$guardianRequired" />
                            </div>
                            <p class="-mt-2 text-xs text-gray-500">{{ $guardianRequired ? 'Guardian details are required for students under 18.' : 'Guardian details are optional for students aged 18 or above.' }}</p>
                            <x-field id="resident-address" label="Address" model="form.address" type="textarea" maxlength="500" required />
                            <div class="grid gap-4 sm:grid-cols-2">
                                <x-field id="resident-aadhaar" label="Aadhaar number" model="form.aadhaar_number" maxlength="14" inputmode="numeric" autocomplete="off" required />
                                <x-field id="resident-pan" label="PAN number" model="form.pan_number" maxlength="10" autocomplete="off" required />
                            </div>
                            @foreach (['photo' => ['Student photo', 'image/jpeg,image/png,image/webp', 'JPG, PNG or WebP, up to 5 MB.'], 'aadhaarDocument' => ['Aadhaar card', '.pdf,.jpg,.jpeg,.png,.webp,application/pdf,image/jpeg,image/png,image/webp', 'PDF or image, up to 5 MB.'], 'panDocument' => ['PAN card', '.pdf,.jpg,.jpeg,.png,.webp,application/pdf,image/jpeg,image/png,image/webp', 'PDF or image, up to 5 MB.']] as $property => [$label, $accept, $hint])
                                <div class="min-w-0" wire:key="resident-upload-{{ $bed->id }}-{{ $property }}">
                                    <label id="resident-{{ $property }}-label" for="resident-{{ $property }}" class="mb-1 block text-sm text-gray-600">{{ $label }} <span aria-hidden="true">*</span></label>
                                    <div wire:ignore>
                                        <input id="resident-{{ $property }}" type="file" wire:model="{{ $property }}" data-filepond data-livewire-property="{{ $property }}" data-label-id="resident-{{ $property }}-label" accept="{{ $accept }}" required aria-describedby="resident-{{ $property }}-hint resident-{{ $property }}-error" class="w-full rounded border border-gray-300 p-2 text-sm aria-invalid:border-red-600">
                                        <p data-filepond-status role="alert" class="mt-1 text-xs text-red-600" hidden></p>
                                    </div>
                                    <p id="resident-{{ $property }}-hint" class="mt-1 text-xs text-gray-500">{{ $hint }}</p>
                                    <p id="resident-{{ $property }}-error" role="alert" class="mt-1 text-xs text-red-600">@error($property){{ $message }}@enderror</p>
                                </div>
                            @endforeach
                            <button type="submit" wire:loading.attr="disabled" wire:target="allocate, photo, aadhaarDocument, panDocument"
                                class="inline-flex w-fit cursor-pointer items-center gap-2 rounded bg-gray-900 px-4 py-2 text-white hover:bg-gray-700 disabled:opacity-50">
                                <x-icon name="check" size="size-4" />Allocate bed
                            </button>
                        </form>
                    @endif
                @endif
            </aside>
        </div>
    @endif
</div>
