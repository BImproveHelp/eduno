<?php

namespace App\Livewire;

use App\Models\Employee;
use App\Models\InventoryItem;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class InventoryAssignments extends Component
{
    use WithPagination;

    #[Locked]
    public ?int $editingId = null;

    #[Locked]
    public ?string $pendingConfirmation = null;

    public array $form = ['inventory_item_id' => '', 'location_type' => 'department', 'department_id' => '', 'employee_id' => '', 'quantity' => '', 'assigned_on' => '', 'notes' => ''];

    public string $notice = '';

    public string $warning = '';

    public function mount(): void
    {
        $this->form['assigned_on'] = now()->toDateString();
    }

    public function boot(): void
    {
        abort_unless($this->owner()->cachedOrganisation() !== null, 403);
    }

    public function cancel(): void
    {
        $this->reset('form', 'editingId', 'pendingConfirmation', 'warning');
        $this->form['assigned_on'] = now()->toDateString();
        $this->resetValidation();
    }

    public function edit(int $id): void
    {
        $record = $this->owner()->inventoryAssignments()->findOrFail($id);
        $this->cancel();
        $this->reset('notice');
        $this->editingId = $record->id;
        foreach (['inventory_item_id', 'department_id', 'employee_id', 'quantity', 'assigned_on', 'notes'] as $field) {
            $this->form[$field] = (string) ($record->getAttribute($field) ?? '');
        }
        $this->form['location_type'] = $record->employee_id ? 'employee' : 'department';
    }

    public function save(bool $confirm = false): void
    {
        $user = $this->owner();
        if (\is_string($this->form['notes'] ?? null)) {
            $this->form['notes'] = trim($this->form['notes']);
        }
        $data = $this->validate([
            'form.inventory_item_id' => ['required', 'integer', Rule::exists('inventory_items', 'id')->where('user_id', $user->id)],
            'form.location_type' => ['required', Rule::in(['department', 'employee'])],
            'form.department_id' => ['exclude_unless:form.location_type,department', 'required', 'integer', Rule::exists('departments', 'id')->where('user_id', $user->id)->whereNull('deleted_at')],
            'form.employee_id' => ['exclude_unless:form.location_type,employee', 'required', 'integer', Rule::exists('employees', 'id')->where('user_id', $user->id)->whereNull('deleted_at')],
            'form.quantity' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'form.assigned_on' => ['required', 'date'],
            'form.notes' => ['nullable', 'string', 'max:5000'],
        ])['form'];
        $data['department_id'] = $data['department_id'] ?? null;
        $data['employee_id'] = $data['employee_id'] ?? null;
        $data['notes'] = ($data['notes'] ?? '') === '' ? null : $data['notes'];
        unset($data['location_type']);

        $confirmation = DB::transaction(function () use ($user, $data, $confirm) {
            $record = $this->editingId === null ? null : $user->inventoryAssignments()->lockForUpdate()->findOrFail($this->editingId);
            if ($data['department_id'] !== null) {
                $user->departments()->lockForUpdate()->findOrFail($data['department_id']);
            } else {
                $user->employees()->lockForUpdate()->findOrFail($data['employee_id']);
            }
            $ids = array_values(array_unique(array_filter([(int) $data['inventory_item_id'], $record?->inventory_item_id])));
            sort($ids);
            $items = $user->inventoryItems()->whereKey($ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            abort_unless($items->count() === \count($ids), 404);
            $item = $items[(int) $data['inventory_item_id']];
            if (! $item->active && (int) ($record?->inventory_item_id ?? 0) !== (int) $data['inventory_item_id']) {
                throw ValidationException::withMessages(['form.inventory_item_id' => 'Select an active item.']);
            }
            $stock = $item->stockBalance();
            $assigned = (int) $item->assignments()->sum('quantity');
            $oldQuantity = $record && (int) $record->inventory_item_id === (int) $data['inventory_item_id'] ? $record->quantity : 0;
            $proposed = $assigned - $oldQuantity + (int) $data['quantity'];
            $signature = hash('sha256', json_encode(['assignment', $this->editingId, $data, $stock, $assigned, $oldQuantity], JSON_THROW_ON_ERROR));
            if ($proposed > $stock && $proposed > $assigned && (! $confirm || $this->pendingConfirmation !== $signature)) {
                return $signature;
            }
            if ($record) {
                $record->update($data);
            } else {
                $user->inventoryAssignments()->create($data);
            }

            return null;
        });
        if ($confirmation !== null) {
            $this->pendingConfirmation = $confirmation;
            $this->warning = 'The assigned quantity will exceed the stock balance. Confirm to save it anyway.';
            $this->notice = '';

            return;
        }
        $this->cancel();
        $this->notice = 'Assignment saved.';
        $this->resetPage();
    }

    public function delete(int $id): void
    {
        DB::transaction(function () use ($id) {
            $user = $this->owner();
            $record = $user->inventoryAssignments()->lockForUpdate()->findOrFail($id);
            $user->inventoryItems()->lockForUpdate()->findOrFail($record->inventory_item_id);
            $record->delete();
        });
        if ($this->editingId === $id) {
            $this->cancel();
        }
        $this->notice = 'Assignment deleted.';
        $this->resetPage();
    }

    public function render(): View
    {
        $user = $this->owner();
        $items = Cache::remember('users:'.$user->id.':inventory-items:options', 300,
            fn () => $user->inventoryItems()->orderBy('name')->get(['id', 'code', 'name', 'active'])->mapWithKeys(fn (InventoryItem $item) => [$item->id => $item->name.' ('.$item->code.')'.($item->active ? '' : ' - inactive')])->all());
        $selectedId = $this->form['inventory_item_id'] ?? '';
        $selected = (\is_string($selectedId) || \is_int($selectedId)) && ctype_digit((string) $selectedId)
            ? $user->inventoryItems()->find((int) $selectedId) : null;

        return view('livewire.inventory-assignments', [
            'items' => $items,
            'selectedStock' => $selected?->stockBalance(),
            'selectedAssigned' => $selected ? (int) $selected->assignments()->sum('quantity') : null,
            'selectedUnit' => $selected?->unit,
            'departments' => $user->departments()->orderBy('department_name')->pluck('department_name', 'id')->all(),
            'employees' => $user->employees()->orderBy('first_name')->get(['id', 'first_name', 'last_name', 'employee_code'])
                ->mapWithKeys(fn (Employee $employee) => [$employee->id => $employee->first_name.' '.$employee->last_name.' ('.$employee->employee_code.')'])->all(),
            'records' => $user->inventoryAssignments()->with(['item', 'department', 'employee'])->orderByDesc('assigned_on')->orderByDesc('id')->paginate(10),
        ]);
    }

    private function owner(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
