@php($holidayMode = $resource === 'holidays')
<section class="academic-scheduler min-w-0 rounded border border-gray-300" aria-label="{{ $holidayMode ? 'Holiday calendar' : 'Academic schedule' }}">
    @foreach (['calendarDate', 'source', 'target', 'start', 'end', 'date', 'view'] as $errorField)
        @error($errorField)
            <p wire:key="calendar-error-{{ $errorField }}" role="alert" class="p-3 text-sm text-red-600">{{ $message }}</p>
        @enderror
    @endforeach
    <div wire:ignore data-academic-calendar data-calendar-mode="{{ $resource }}" data-date="{{ $calendarDate }}" class="grid min-w-0 lg:grid-cols-[16rem_minmax(0,1fr)]">
        <aside class="flex flex-col gap-4 border-b border-gray-300 p-4 lg:border-r lg:border-b-0">
            <div data-calendar-grid></div>
            <button type="button" data-calendar-create class="cursor-pointer rounded border border-gray-300 bg-gray-100 p-2 text-sm hover:bg-gray-200">{{ $holidayMode ? '+ Create Holiday' : '+ Create Event' }}</button>
            @if ($holidayMode)
                <p class="text-xs text-gray-600">Click a day to add a holiday. Hover or focus a holiday for Edit and Delete, or drag it to another day. Use Edit on touch devices.</p>
            @else
                <p class="text-xs text-gray-600">Hover or focus an event for Edit and Delete. Drag a timed event by its top edge to reschedule; drag all-day entries to another day. Use Edit on touch devices.</p>
            @endif
        </aside>
        <div class="flex min-w-0 flex-col gap-4 p-4">
            <header class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-xl font-semibold">{{ $holidayMode ? 'Holiday Calendar' : 'My Schedule' }}</h2>
                <div class="flex flex-wrap gap-2">
                    <button type="button" data-calendar-prev aria-label="Previous period" class="cursor-pointer rounded border border-gray-300 px-3 py-2 text-sm hover:bg-gray-100">&lt;</button>
                    <button type="button" data-calendar-today class="cursor-pointer rounded border border-gray-300 px-3 py-2 text-sm hover:bg-gray-100">Today</button>
                    <button type="button" data-calendar-next aria-label="Next period" class="cursor-pointer rounded border border-gray-300 px-3 py-2 text-sm hover:bg-gray-100">&gt;</button>
                    @foreach (['day' => 'Day', 'week' => 'Week', 'weekdays' => 'Weekdays'] as $view => $label)
                        <button type="button" wire:key="calendar-view-{{ $view }}" data-calendar-view="{{ $view }}" aria-pressed="{{ $view === 'week' ? 'true' : 'false' }}"
                            class="cursor-pointer rounded border border-gray-300 px-3 py-2 text-sm hover:bg-gray-100 aria-pressed:bg-gray-200">{{ $label }}</button>
                    @endforeach
                </div>
            </header>
            <p data-calendar-period aria-live="polite" class="text-sm text-gray-600"></p>
            <p data-calendar-status role="status" class="text-sm text-gray-600">Loading calendar...</p>
            <div class="overflow-x-auto">
                <div data-calendar-board class="min-w-[36rem]">
                    <div data-calendar-all-day class="calendar-all-day"></div>
                    <div data-calendar-schedule class="calendar-schedule"></div>
                </div>
            </div>
        </div>
    </div>
</section>

<div x-data x-effect="if ($wire.calendarFormOpen) { if (!$refs.eventDialog.open) $refs.eventDialog.showModal(); } else { $refs.eventDialog.close(); }">
    <dialog wire:ignore.self x-ref="eventDialog" x-on:cancel.prevent="$wire.cancelEdit()" aria-labelledby="calendar-event-heading"
        class="m-auto max-h-[90dvh] w-[calc(100%_-_2rem)] max-w-2xl overflow-y-auto rounded border border-gray-300 bg-white p-4 text-gray-900 backdrop:bg-black/25 sm:p-6">
        <form wire:submit="save" novalidate class="flex flex-col gap-4">
            <h2 id="calendar-event-heading" class="text-xl font-semibold">{{ $editingId ? 'Edit' : 'Create' }} {{ $holidayMode ? 'holiday' : 'event' }}</h2>
            <p class="text-sm text-gray-600">Fields marked * are required.</p>
            <div class="grid gap-4 sm:grid-cols-2">
                @foreach (array_filter(['title' => 'Title', 'category' => $holidayMode ? null : 'Category', 'starts_on' => 'Start date', 'ends_on' => 'End date', 'academic_session_id' => 'Academic session', 'details' => 'Details']) as $field => $label)
                    <div wire:key="event-form-{{ $field }}" @class(['sm:col-span-2' => in_array($field, ['title', 'details'])])>
                        <label for="event-{{ $field }}" class="mb-1 block text-sm text-gray-600">{{ $label }} @if (!in_array($field, ['details', 'academic_session_id']))<span aria-hidden="true">*</span>@endif</label>
                        @if ($field === 'category' || $field === 'academic_session_id')
                            <select id="event-{{ $field }}" wire:model="form.{{ $field }}" @required($field === 'category') aria-describedby="event-{{ $field }}-error" @error('form.'.$field) aria-invalid="true" @enderror
                                class="w-full rounded border border-gray-300 p-2 aria-invalid:border-red-600">
                                @if ($field === 'category')
                                    <option value="event">Academic event</option><option value="holiday">Holiday</option>
                                @else
                                    <option value="">All sessions</option>
                                    @foreach ($parents['academic_session_id'] as $id => $option)
                                        <option wire:key="event-session-{{ $id }}" value="{{ $id }}">{{ $option }}</option>
                                    @endforeach
                                @endif
                            </select>
                        @elseif ($field === 'details')
                            <textarea id="event-{{ $field }}" rows="3" maxlength="10000" wire:model="form.details" aria-describedby="event-details-error"
                                @error('form.details') aria-invalid="true" @enderror class="w-full rounded border border-gray-300 p-2 aria-invalid:border-red-600"></textarea>
                        @else
                            <input id="event-{{ $field }}" type="{{ $field === 'title' ? 'text' : 'date' }}" required wire:model="form.{{ $field }}" @if ($field === 'title') maxlength="255" @endif
                                aria-describedby="event-{{ $field }}-error" @error('form.'.$field) aria-invalid="true" @enderror class="w-full rounded border border-gray-300 p-2 aria-invalid:border-red-600">
                        @endif
                        <p id="event-{{ $field }}-error" role="alert" class="mt-1 text-xs text-red-600">@error('form.'.$field){{ $message }}@enderror</p>
                    </div>
                @endforeach
                @unless ($holidayMode)
                <div class="sm:col-span-2">
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model.live="form.all_day" class="accent-gray-600"> All day</label>
                    <p role="alert" class="mt-1 text-xs text-red-600">@error('form.all_day'){{ $message }}@enderror</p>
                </div>
                @if (! $form['all_day'])
                    @foreach (['starts_time' => 'Start time', 'ends_time' => 'End time'] as $field => $label)
                        <div wire:key="event-time-{{ $field }}">
                            <label for="event-{{ $field }}" class="mb-1 block text-sm text-gray-600">{{ $label }} *</label>
                            <input id="event-{{ $field }}" type="time" required wire:model="form.{{ $field }}" aria-describedby="event-{{ $field }}-error"
                                @error('form.'.$field) aria-invalid="true" @enderror class="w-full rounded border border-gray-300 p-2 aria-invalid:border-red-600">
                            <p id="event-{{ $field }}-error" role="alert" class="mt-1 text-xs text-red-600">@error('form.'.$field){{ $message }}@enderror</p>
                        </div>
                    @endforeach
                @endif
                @endunless
            </div>
            <div class="flex justify-end gap-3">
                <button type="button" wire:click="cancelEdit" class="cursor-pointer rounded border border-gray-300 px-3 py-2 text-sm">Cancel</button>
                <button type="submit" wire:loading.attr="disabled" wire:target="save" class="cursor-pointer rounded border border-gray-300 bg-gray-100 px-3 py-2 text-sm hover:bg-gray-200 disabled:opacity-50">{{ $editingId ? 'Save changes' : ($holidayMode ? 'Create holiday' : 'Create event') }}</button>
            </div>
        </form>
    </dialog>
</div>
