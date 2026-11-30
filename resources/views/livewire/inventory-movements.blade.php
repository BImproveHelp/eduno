<div class="flex flex-col gap-6">
    @if ($notice)<p role="status" class="rounded border border-gray-300 p-3">{{ $notice }}</p>@endif
    @if ($warning)
        <div role="alert" class="flex flex-wrap items-center gap-3 rounded border border-gray-300 p-3">
            <p>{{ $warning }}</p>
            @if ($pendingDeleteId)
                <button type="button" wire:click="delete({{ $pendingDeleteId }}, true)" wire:loading.attr="disabled" class="rounded border border-gray-300 bg-gray-100 p-2">Confirm deletion</button>
            @else
                <button type="button" wire:click="save(true)" wire:loading.attr="disabled" class="rounded border border-gray-300 bg-gray-100 p-2">Confirm save</button>
            @endif
            <button type="button" wire:click="cancel" class="underline">Cancel</button>
        </div>
    @endif
    <p class="text-sm text-gray-600">
        Purchases and stock entries increase stock; consumption decreases it. Changes to saved transactions recalculate the balance.
        <a href="{{ route('inventory.supplies') }}" class="underline underline-offset-4">Manage other inventory items</a>.
    </p>
    <form wire:submit="save" novalidate class="flex flex-col gap-4 rounded border border-gray-300 p-4 sm:p-6">
        <h2 class="text-xl font-semibold">{{ $editingId ? 'Edit' : 'Add' }} {{ strtolower($title) }}</h2>
        <div class="grid gap-4 md:grid-cols-2">
            <x-field id="movement-item" label="Item" model="form.inventory_item_id" :options="$items" live required />
            <x-field id="movement-quantity" label="Quantity" model="form.quantity" type="number" min="1" max="1000000000" step="1" required />
            <x-field id="movement-date" label="Date" model="form.occurred_on" type="date" required />
            <x-field id="movement-reference" label="Reference" model="form.reference" maxlength="100" />
            @if ($type === 'purchase')
                <x-field id="movement-supplier" label="Supplier" model="form.supplier" maxlength="150" />
                <x-field id="movement-cost" label="Unit cost" model="form.unit_cost" type="number" min="0" max="9999999999.99" step="0.01" />
            @endif
            <x-field id="movement-notes" label="Notes" model="form.notes" type="textarea" maxlength="5000" class="md:col-span-2" />
        </div>
        @if ($selectedStock !== null)<p class="text-sm text-gray-600">Current stock: {{ $selectedStock }} {{ $selectedUnit }}</p>@endif
        <div class="flex flex-wrap justify-end gap-4">
            @if ($editingId)<button type="button" wire:click="cancel" class="rounded border border-gray-300 p-2">Cancel</button>@endif
            <button type="submit" wire:loading.attr="disabled" wire:target="save" class="rounded border border-gray-300 bg-gray-100 p-2 hover:bg-gray-200 disabled:opacity-50">{{ $editingId ? 'Update transaction' : 'Add transaction' }}</button>
        </div>
    </form>
    <section class="flex flex-col gap-4 rounded border border-gray-300 p-4 sm:p-6">
        <h2 class="text-xl font-semibold">{{ $title }} transactions</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-gray-300 text-gray-600"><tr><th scope="col" class="p-3">Date</th><th scope="col" class="p-3">Item</th><th scope="col" class="p-3">Quantity</th><th scope="col" class="p-3">Reference</th><th scope="col" class="p-3">Actions</th></tr></thead>
                <tbody>
                    @forelse ($records as $record)
                        <tr wire:key="movement-{{ $record->id }}" class="border-b border-gray-300">
                            <td class="p-3">{{ $record->occurred_on }}</td><td class="p-3">{{ $record->item->name }} ({{ $record->item->code }})</td><td class="p-3">{{ $record->quantity }} {{ $record->item->unit }}</td><td class="p-3">{{ $record->reference ?? '—' }}</td>
                            <td class="p-3"><div class="flex gap-3"><button type="button" wire:click="edit({{ $record->id }})" class="underline">Edit<span class="sr-only"> {{ $record->item->name }}</span></button><button type="button" wire:click="delete({{ $record->id }})" wire:confirm="Delete this transaction? This changes the current stock balance." class="underline">Delete<span class="sr-only"> {{ $record->item->name }}</span></button></div></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="p-3 text-gray-600">No transactions found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $records->links() }}
    </section>
</div>
