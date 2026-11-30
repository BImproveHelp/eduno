<div class="flex flex-col gap-6">
    @if ($notice)<p role="status" class="rounded border border-gray-300 p-3">{{ $notice }}</p>@endif
    @if ($actionError)<p role="alert" class="rounded border border-red-600 p-3 text-red-600">{{ $actionError }}</p>@endif
    <form wire:submit="save" novalidate class="flex flex-col gap-4 rounded border border-gray-300 p-4 sm:p-6">
        <h2 class="text-xl font-semibold">{{ $editingId ? 'Edit' : 'Add' }} item</h2>
        <div class="grid gap-4 md:grid-cols-2">
            <x-field id="item-code" label="Item code" model="form.code" maxlength="50" required hint="Use letters, numbers, hyphens or underscores." />
            <x-field id="item-name" label="Name" model="form.name" maxlength="150" required />
            <x-field id="item-unit" label="Unit" model="form.unit" maxlength="30" required hint="For example, piece or box. Quantities are whole units." />
        </div>
        <label class="flex items-center gap-3">
            <input type="checkbox" role="switch" wire:model="form.active" class="peer sr-only">
            <span class="relative h-6 w-11 rounded-full bg-gray-300 after:absolute after:start-1 after:top-1 after:size-4 after:rounded-full after:bg-white after:transition-transform peer-checked:bg-gray-600 peer-checked:after:translate-x-5 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-gray-500"></span>
            <span>Active</span>
        </label>
        @error('form.active')<p role="alert" class="text-xs text-red-600">{{ $message }}</p>@enderror
        <div class="flex flex-wrap justify-end gap-4">
            @if ($editingId)<button type="button" wire:click="cancel" class="cursor-pointer rounded border border-gray-300 p-2">Cancel</button>@endif
            <button type="submit" wire:loading.attr="disabled" wire:target="save" class="cursor-pointer rounded border border-gray-300 bg-gray-100 p-2 hover:bg-gray-200 disabled:opacity-50">{{ $editingId ? 'Update item' : 'Add item' }}</button>
        </div>
    </form>
    <section class="flex flex-col gap-4 rounded border border-gray-300 p-4 sm:p-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <h2 class="text-xl font-semibold">{{ $title }}</h2>
            <div class="w-full sm:w-64"><label for="item-search" class="mb-1 block text-sm text-gray-600">Search by name or code</label><input id="item-search" type="search" wire:model.live.debounce.300ms="search" class="w-full rounded border border-gray-300 p-2"></div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-gray-300 text-gray-600"><tr><th scope="col" class="p-3">Code</th><th scope="col" class="p-3">Name</th><th scope="col" class="p-3">Stock</th><th scope="col" class="p-3">Status</th><th scope="col" class="p-3">Actions</th></tr></thead>
                <tbody>
                    @forelse ($items as $item)
                        <tr wire:key="inventory-item-{{ $item->id }}" class="border-b border-gray-300">
                            <td class="p-3">{{ $item->code }}</td><td class="p-3">{{ $item->name }}</td><td class="p-3">{{ (int) $item->received - (int) $item->consumed }} {{ $item->unit }}</td><td class="p-3">{{ $item->active ? 'Active' : 'Inactive' }}</td>
                            <td class="p-3"><div class="flex gap-3"><button type="button" wire:click="edit({{ $item->id }})" class="underline">Edit<span class="sr-only"> {{ $item->name }}</span></button><button type="button" wire:click="delete({{ $item->id }})" wire:confirm="Delete this item? Items with transactions or assignments cannot be deleted." class="underline">Delete<span class="sr-only"> {{ $item->name }}</span></button></div></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="p-3 text-gray-600">No items found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $items->links() }}
    </section>
</div>
