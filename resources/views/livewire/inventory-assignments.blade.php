<div class="flex flex-col gap-6">
    @if ($notice)<p role="status" class="rounded border border-gray-300 p-3">{{ $notice }}</p>@endif
    @if ($warning)
        <div role="alert" class="flex flex-wrap items-center gap-3 rounded border border-gray-300 p-3">
            <p>{{ $warning }}</p>
            <button type="button" wire:click="save(true)" wire:loading.attr="disabled" class="rounded border border-gray-300 bg-gray-100 p-2">Confirm save</button>
            <button type="button" wire:click="cancel" class="underline">Cancel</button>
        </div>
    @endif
    <p class="text-sm text-gray-600">Assignments record where quantities are held. They do not change the stock balance.</p>
    <form wire:submit="save" novalidate class="flex flex-col gap-4 rounded border border-gray-300 p-4 sm:p-6">
        <h2 class="text-xl font-semibold">{{ $editingId ? 'Edit assignment' : 'Assign assets' }}</h2>
        <div class="grid gap-4 md:grid-cols-2">
            <x-field id="assignment-item" label="Item" model="form.inventory_item_id" :options="$items" live required />
            <x-field id="assignment-location-type" label="Assignment type" model="form.location_type" :options="['department' => 'Department', 'employee' => 'Employee']" live required />
            @if ($form['location_type'] === 'department')
                <x-field id="assignment-department" label="Department" model="form.department_id" :options="$departments" required />
            @elseif ($form['location_type'] === 'employee')
                <x-field id="assignment-employee" label="Employee" model="form.employee_id" :options="$employees" required />
            @endif
            <x-field id="assignment-quantity" label="Quantity" model="form.quantity" type="number" min="1" max="1000000000" step="1" required />
            <x-field id="assignment-date" label="Assignment date" model="form.assigned_on" type="date" required />
            <x-field id="assignment-notes" label="Notes" model="form.notes" type="textarea" maxlength="5000" class="md:col-span-2" />
        </div>
        @if ($selectedStock !== null)<p class="text-sm text-gray-600">Current stock: {{ $selectedStock }} {{ $selectedUnit }}; assigned: {{ $selectedAssigned }} {{ $selectedUnit }}.</p>@endif
        <div class="flex flex-wrap justify-end gap-4">
            @if ($editingId)<button type="button" wire:click="cancel" class="rounded border border-gray-300 p-2">Cancel</button>@endif
            <button type="submit" wire:loading.attr="disabled" wire:target="save" class="rounded border border-gray-300 bg-gray-100 p-2 hover:bg-gray-200 disabled:opacity-50">{{ $editingId ? 'Update assignment' : 'Add assignment' }}</button>
        </div>
    </form>
    <section class="flex flex-col gap-4 rounded border border-gray-300 p-4 sm:p-6">
        <h2 class="text-xl font-semibold">Assignments</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-gray-300 text-gray-600"><tr><th scope="col" class="p-3">Date</th><th scope="col" class="p-3">Item</th><th scope="col" class="p-3">Assigned to</th><th scope="col" class="p-3">Quantity</th><th scope="col" class="p-3">Actions</th></tr></thead>
                <tbody>
                    @forelse ($records as $record)
                        <tr wire:key="assignment-{{ $record->id }}" class="border-b border-gray-300">
                            <td class="p-3">{{ $record->assigned_on }}</td><td class="p-3">{{ $record->item->name }}</td>
                            <td class="p-3">@if ($record->department){{ $record->department->department_name }}@elseif ($record->employee){{ $record->employee->first_name }} {{ $record->employee->last_name }}@endif</td>
                            <td class="p-3">{{ $record->quantity }} {{ $record->item->unit }}</td>
                            <td class="p-3"><div class="flex gap-3"><button type="button" wire:click="edit({{ $record->id }})" class="underline">Edit<span class="sr-only"> {{ $record->item->name }}</span></button><button type="button" wire:click="delete({{ $record->id }})" wire:confirm="Delete this assignment?" class="underline">Delete<span class="sr-only"> {{ $record->item->name }}</span></button></div></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="p-3 text-gray-600">No assignments found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $records->links() }}
    </section>
</div>
