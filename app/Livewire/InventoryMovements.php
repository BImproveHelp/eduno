<?php

namespace App\Livewire;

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

class InventoryMovements extends Component
{
    use WithPagination;

    public const TYPES = ['purchase' => 'Purchase', 'stock' => 'Stock Entry', 'consumption' => 'Consumption'];

    #[Locked]
    public string $type;

    #[Locked]
    public ?int $editingId = null;

    #[Locked]
    public ?string $pendingConfirmation = null;

    #[Locked]
    public ?int $pendingDeleteId = null;

    public array $form = ['inventory_item_id' => '', 'quantity' => '', 'occurred_on' => '', 'supplier' => '', 'unit_cost' => '', 'reference' => '', 'notes' => ''];

    public string $notice = '';

    public string $warning = '';

    public function mount(string $type): void
    {
        abort_unless(isset(self::TYPES[$type]), 404);
        $this->type = $type;
        $this->form['occurred_on'] = now()->toDateString();
    }

    public function boot(): void
    {
        abort_unless($this->owner()->cachedOrganisation() !== null, 403);
    }

    public function cancel(): void
    {
        $this->reset('form', 'editingId', 'pendingConfirmation', 'pendingDeleteId', 'warning');
        $this->form['occurred_on'] = now()->toDateString();
        $this->resetValidation();
    }

    public function edit(int $id): void
    {
        $record = $this->records()->findOrFail($id);
        $this->cancel();
        $this->reset('notice');
        $this->editingId = $record->id;
        foreach (array_keys($this->form) as $field) {
            $this->form[$field] = (string) ($record->getAttribute($field) ?? '');
        }
    }

    public function save(bool $confirm = false): void
    {
        $user = $this->owner();
        foreach (['supplier', 'reference', 'notes'] as $field) {
            if (\is_string($this->form[$field] ?? null)) {
                $this->form[$field] = trim($this->form[$field]);
            }
        }
        $data = $this->validate([
            'form.inventory_item_id' => ['required', 'integer', Rule::exists('inventory_items', 'id')->where('user_id', $user->id)],
            'form.quantity' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'form.occurred_on' => ['required', 'date'],
            'form.supplier' => ['nullable', 'string', 'max:150'],
            'form.unit_cost' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99', 'decimal:0,2'],
            'form.reference' => ['nullable', 'string', 'max:100'],
            'form.notes' => ['nullable', 'string', 'max:5000'],
        ])['form'];
        foreach (['supplier', 'unit_cost', 'reference', 'notes'] as $field) {
            $data[$field] = ($data[$field] ?? '') === '' ? null : $data[$field];
        }
        if ($this->type !== 'purchase') {
            $data['supplier'] = null;
            $data['unit_cost'] = null;
        }

        $result = DB::transaction(function () use ($user, $data, $confirm) {
            $record = $this->editingId === null ? null : $this->records()->lockForUpdate()->findOrFail($this->editingId);
            $ids = array_values(array_unique(array_filter([(int) $data['inventory_item_id'], $record?->inventory_item_id])));
            sort($ids);
            $items = $user->inventoryItems()->whereKey($ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            abort_unless($items->count() === \count($ids), 404);
            if (! $items[(int) $data['inventory_item_id']]->active && (int) ($record?->inventory_item_id ?? 0) !== (int) $data['inventory_item_id']) {
                throw ValidationException::withMessages(['form.inventory_item_id' => 'Select an active item.']);
            }
            $effects = array_fill_keys($ids, 0);
            if ($record) {
                $effects[$record->inventory_item_id] -= $record->type === 'consumption' ? -$record->quantity : $record->quantity;
            }
            $effects[(int) $data['inventory_item_id']] += $this->type === 'consumption' ? -(int) $data['quantity'] : (int) $data['quantity'];
            $balances = [];
            foreach ($ids as $id) {
                $balances[$id] = $items[$id]->stockBalance();
            }
            $negative = collect($effects)->contains(fn ($effect, $id) => $effect < 0 && $balances[$id] + $effect < 0);
            $signature = hash('sha256', json_encode(['save', $this->editingId, $this->type, $data, $balances, $effects], JSON_THROW_ON_ERROR));
            if ($negative && (! $confirm || $this->pendingConfirmation !== $signature)) {
                return ['confirmation' => $signature];
            }
            if ($record) {
                $record->update($data);
            } else {
                $user->inventoryMovements()->create([...$data, 'type' => $this->type]);
            }

            return ['confirmation' => null];
        });

        if ($result['confirmation'] !== null) {
            $this->pendingConfirmation = $result['confirmation'];
            $this->pendingDeleteId = null;
            $this->warning = 'This change will leave stock below zero. Confirm to save it anyway.';
            $this->notice = '';

            return;
        }
        $this->cancel();
        $this->notice = 'Transaction saved.';
        $this->resetPage();
    }

    public function delete(int $id, bool $confirm = false): void
    {
        $result = DB::transaction(function () use ($id, $confirm) {
            $user = $this->owner();
            $record = $this->records()->lockForUpdate()->findOrFail($id);
            $item = $user->inventoryItems()->lockForUpdate()->findOrFail($record->inventory_item_id);
            $balance = $item->stockBalance();
            $effect = $record->type === 'consumption' ? $record->quantity : -$record->quantity;
            $signature = hash('sha256', json_encode(['delete', $id, $record->inventory_item_id, $record->quantity, $record->type, $balance], JSON_THROW_ON_ERROR));
            if ($effect < 0 && $balance + $effect < 0 && (! $confirm || $this->pendingConfirmation !== $signature)) {
                return $signature;
            }
            $record->delete();

            return null;
        });
        if ($result !== null) {
            $this->pendingConfirmation = $result;
            $this->pendingDeleteId = $id;
            $this->warning = 'Deleting this transaction will leave stock below zero. Confirm to delete it anyway.';
            $this->notice = '';

            return;
        }
        if ($this->editingId === $id) {
            $this->cancel();
        } else {
            $this->reset('pendingConfirmation', 'pendingDeleteId', 'warning');
        }
        $this->notice = 'Transaction deleted.';
        $this->resetPage();
    }

    public function render(): View
    {
        $user = $this->owner();
        $options = Cache::remember('users:'.$user->id.':inventory-items:options', 300,
            fn () => $user->inventoryItems()->orderBy('name')->get(['id', 'code', 'name', 'active'])->mapWithKeys(fn (InventoryItem $item) => [$item->id => $item->name.' ('.$item->code.')'.($item->active ? '' : ' - inactive')])->all());
        $selectedId = $this->form['inventory_item_id'] ?? '';
        $selected = (\is_string($selectedId) || \is_int($selectedId)) && ctype_digit((string) $selectedId)
            ? $user->inventoryItems()->find((int) $selectedId) : null;

        return view('livewire.inventory-movements', [
            'title' => self::TYPES[$this->type],
            'items' => $options,
            'selectedStock' => $selected?->stockBalance(),
            'selectedUnit' => $selected?->unit,
            'records' => $this->records()->with('item')->orderByDesc('occurred_on')->orderByDesc('id')->paginate(10),
        ]);
    }

    private function records()
    {
        return $this->owner()->inventoryMovements()->where('type', $this->type);
    }

    private function owner(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
