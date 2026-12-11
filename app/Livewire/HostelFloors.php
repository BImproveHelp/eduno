<?php

namespace App\Livewire;

use App\Livewire\Concerns\InteractsWithHostel;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class HostelFloors extends Component
{
    use InteractsWithHostel;
    use WithPagination;

    #[Locked]
    public ?int $editingId = null;

    public array $form = ['name' => '', 'level' => ''];

    public string $search = '';

    public string $notice = '';

    public string $actionError = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function edit(int $id): void
    {
        $floor = $this->owner()->hostelFloors()->findOrFail($id);
        $this->cancel();
        $this->editingId = $floor->id;
        $this->form = ['name' => $floor->name, 'level' => (string) $floor->level];
    }

    public function cancel(): void
    {
        $this->reset('form', 'editingId', 'notice', 'actionError');
        $this->resetValidation();
    }

    public function save(): void
    {
        $user = $this->owner();
        $floor = $this->editingId === null ? null : $user->hostelFloors()->findOrFail($this->editingId);
        if (\is_string($this->form['name'] ?? null)) {
            $this->form['name'] = trim($this->form['name']);
        }
        $data = $this->validate([
            'form.name' => ['required', 'string', 'max:60', Rule::unique('hostel_floors', 'name')->where('user_id', $user->id)->ignore($floor?->id)],
            'form.level' => ['required', 'integer', 'between:-5,200', Rule::unique('hostel_floors', 'level')->where('user_id', $user->id)->ignore($floor?->id)],
        ], [
            'form.name.unique' => 'A floor with this name already exists.',
            'form.level.unique' => 'Another floor already uses this level.',
        ])['form'];

        try {
            $floor === null ? $user->hostelFloors()->create($data) : $floor->update($data);
        } catch (UniqueConstraintViolationException) {
            $this->addError('form.level', 'Another floor already uses this name or level.');

            return;
        }

        $this->cancel();
        $this->notice = $floor === null ? 'Floor added.' : 'Floor updated.';
    }

    public function delete(int $id): void
    {
        $this->reset('notice', 'actionError');
        $deleted = DB::transaction(function () use ($id) {
            $floor = $this->owner()->hostelFloors()->lockForUpdate()->findOrFail($id);
            if ($floor->rooms()->exists()) {
                return false;
            }

            return (bool) $floor->delete();
        });

        if (! $deleted) {
            $this->actionError = 'Delete or move this floor\'s rooms before deleting the floor.';

            return;
        }
        if ($this->editingId === $id) {
            $this->cancel();
        }
        $this->notice = 'Floor deleted.';
    }

    public function render(): View
    {
        $search = mb_substr(trim($this->search), 0, 100);
        $floors = $this->owner()->hostelFloors()
            ->withCount(['rooms', 'beds', 'beds as occupied_beds_count' => fn ($query) => $query->whereHas('resident')])
            ->when($search !== '', fn ($query) => $query->whereLike('name', '%'.$search.'%'))
            ->orderBy('level')
            ->paginate(10);

        return view('livewire.hostel.floors', ['floors' => $floors]);
    }
}
