<div class="flex flex-col gap-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h2 class="flex items-center gap-2 text-xl font-semibold"><x-icon name="sliders" />Modules</h2>
            <p class="text-gray-600">Choose the modules you use. Only the selected modules appear in the left menu and can be opened, keeping your dashboard simple.</p>
        </div>
        <div class="flex gap-2">
            <button type="button" wire:click="selectAll" class="inline-flex cursor-pointer items-center gap-2 rounded border border-gray-300 px-3 py-2 text-sm hover:bg-gray-100"><x-icon name="check" size="size-4" />Select all</button>
            <button type="button" wire:click="clearAll" class="cursor-pointer rounded border border-gray-300 px-3 py-2 text-sm hover:bg-gray-100">Clear</button>
        </div>
    </div>

    <form wire:submit="save" class="flex flex-col gap-6">
        <fieldset>
            <legend class="sr-only">Modules shown in the menu</legend>
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($groups as $key => $group)
                    @php $locked = in_array($key, $alwaysEnabled, true); @endphp
                    <label wire:key="module-{{ $key }}"
                        class="group relative flex cursor-pointer flex-col gap-3 rounded border border-gray-300 bg-white p-4 transition hover:-translate-y-0.5 hover:border-gray-500 hover:shadow-sm has-checked:border-gray-900 has-checked:bg-gray-50 has-checked:ring-1 has-checked:ring-gray-900 has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-gray-900 has-disabled:cursor-default motion-reduce:transition-none motion-reduce:hover:translate-y-0">
                        @if ($locked)
                            <input type="checkbox" checked disabled class="sr-only">
                        @else
                            <input type="checkbox" value="{{ $key }}" wire:model.live="modules" class="sr-only">
                        @endif
                        <span class="flex items-start justify-between gap-3">
                            <span class="flex items-center gap-3">
                                <span class="grid size-10 place-items-center rounded bg-gray-100 text-gray-700 group-has-checked:bg-gray-900 group-has-checked:text-white">
                                    <x-icon :name="$group['icon']" />
                                </span>
                                <span>
                                    <span class="block font-semibold">{{ $group['label'] }}</span>
                                    <span class="block text-xs text-gray-500">{{ $locked ? 'Always on' : count($group['items']).' '.\Illuminate\Support\Str::plural('menu', count($group['items'])) }}</span>
                                </span>
                            </span>
                            <span class="grid size-5 shrink-0 place-items-center rounded border border-gray-300 text-transparent group-has-checked:border-gray-900 group-has-checked:bg-gray-900 group-has-checked:text-white" aria-hidden="true">
                                <x-icon :name="$locked ? 'lock' : 'check'" size="size-3.5" />
                            </span>
                        </span>
                        <span class="flex flex-wrap gap-1.5">
                            @foreach ($group['items'] as $item)
                                <span class="rounded bg-gray-100 px-2 py-0.5 text-xs text-gray-600">{{ $item['label'] }}</span>
                            @endforeach
                        </span>
                    </label>
                @endforeach
            </div>
            @error('modules.*')<p role="alert" class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
        </fieldset>

        <div class="flex flex-wrap items-center gap-3">
            <button type="submit" wire:loading.attr="disabled" wire:target="save" class="inline-flex cursor-pointer items-center gap-2 rounded bg-gray-900 px-4 py-2 text-white hover:bg-gray-700 disabled:opacity-50">
                <x-icon name="check" size="size-4" />Save settings
            </button>
            <p class="text-sm text-gray-500">{{ count($modules) }} of {{ count($groups) - count($alwaysEnabled) }} optional modules selected.</p>
        </div>
    </form>
</div>
