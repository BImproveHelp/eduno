<?php

namespace App\Livewire;

use App\Models\InventoryItem;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class InventoryItems extends Component
{
    use WithPagination;

    #[Locked]
    public string $category;

    #[Locked]
    public ?int $editingId = null;

    public array $form = ['code' => '', 'name' => '', 'unit' => 'piece', 'active' => true];

    public string $search = '';

    public string $notice = '';

    public string $actionError = '';

    public function mount(string $category): void
    {
        abort_unless(isset(InventoryItem::CATEGORIES[$category]), 404);
        $this->category = $category;
    }

    public function boot(): void
    {
        abort_unless($this->owner()->cachedOrganisation() !== null, 403);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function cancel(): void
    {
        $this->reset('form', 'editingId');
        $this->resetValidation();
    }

    public function edit(int $id): void
    {
        $item = $this->items()->findOrFail($id);
        $this->cancel();
        $this->reset('notice', 'actionError');
        $this->editingId = $item->id;
        $this->form = ['code' => $item->code, 'name' => $item->name, 'unit' => $item->unit, 'active' => $item->active];
    }

    public function save(): void
    {
        $user = $this->owner();
        $item = $this->editingId === null ? null : $this->items()->findOrFail($this->editingId);
        foreach (['code', 'name', 'unit'] as $field) {
            if (\is_string($this->form[$field] ?? null)) {
                $this->form[$field] = trim($this->form[$field]);
            }
        }
        if (\is_string($this->form['code'] ?? null)) {
            $this->form['code'] = strtoupper($this->form['code']);
        }
        $data = $this->validate([
            'form.code' => ['required', 'string', 'max:50', 'regex:/^[A-Z0-9_-]+$/', Rule::unique('inventory_items', 'code')->where('user_id', $user->id)->ignore($item?->id)],
            'form.name' => ['required', 'string', 'max:150'],
            'form.unit' => ['required', 'string', 'max:30'],
            'form.active' => ['required', 'boolean'],
        ])['form'];
        $this->reset('notice', 'actionError');

        try {
            DB::transaction(function () use ($user, $data, $item) {
                if ($item === null) {
                    $user->inventoryItems()->create([...$data, 'category' => $this->category]);

                    return;
                }
                $current = $this->items()->lockForUpdate()->findOrFail($item->id);
                if ($current->unit !== $data['unit'] && ($current->movements()->exists() || $current->assignments()->exists())) {
                    throw ValidationException::withMessages(['form.unit' => 'The unit cannot be changed while this item has transactions or assignments.']);
                }
                $current->update($data);
            });
        } catch (UniqueConstraintViolationException $exception) {
            if (! $user->inventoryItems()->where('code', $data['code'])->when($item, fn ($query) => $query->whereKeyNot($item->id))->exists()) {
                throw $exception;
            }
            $this->addError('form.code', 'This item code is already in use.');

            return;
        }
        $this->cancel();
        $this->notice = $item ? 'Item updated.' : 'Item added.';
        $this->resetPage();
    }

    public function delete(int $id): void
    {
        $this->reset('notice', 'actionError');
        $deleted = DB::transaction(function () use ($id) {
            $item = $this->items()->lockForUpdate()->findOrFail($id);
            if ($item->movements()->exists() || $item->assignments()->exists()) {
                return false;
            }
            $item->delete();

            return true;
        });
        if (! $deleted) {
            $this->actionError = 'This item has stock transactions or assignments. Keep it inactive instead.';

            return;
        }
        if ($this->editingId === $id) {
            $this->cancel();
        }
        $this->notice = 'Item deleted.';
        $this->resetPage();
    }

    public function render(): View
    {
        $search = trim($this->search);
        $items = $this->items()
            ->withSum(['movements as received' => fn ($query) => $query->whereIn('type', ['purchase', 'stock'])], 'quantity')
            ->withSum(['movements as consumed' => fn ($query) => $query->where('type', 'consumption')], 'quantity')
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query->whereLike('name', '%'.$search.'%')->orWhereLike('code', '%'.$search.'%')))
            ->orderBy('name')->orderBy('id')->paginate(10);

        return view('livewire.inventory-items', ['items' => $items, 'title' => InventoryItem::CATEGORIES[$this->category]]);
    }

    private function items()
    {
        return $this->owner()->inventoryItems()->where('category', $this->category);
    }

    private function owner(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
