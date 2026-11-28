<?php

namespace App\Livewire;

use App\Models\Designation;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class Designations extends Component
{
    use WithPagination;

    public array $form = ['designation_code' => '', 'designation_name' => '', 'description' => '', 'status' => true];

    public string $search = '';

    public bool $showBin = false;

    public string $notice = '';

    public string $actionError = '';

    #[Locked]
    public ?int $editingId = null;

    public function boot(): void
    {
        abort_unless(auth()->user()?->cachedOrganisation() !== null, 403);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function showList(bool $bin): void
    {
        $this->cancelEdit();
        $this->showBin = $bin;
        $this->reset('search', 'notice', 'actionError');
        $this->resetPage();
    }

    public function cancelEdit(): void
    {
        $this->reset('form', 'editingId');
        $this->resetValidation();
    }

    public function edit(int $id): void
    {
        $designation = auth()->user()->designations()->findOrFail($id);
        $this->editingId = $designation->id;
        foreach (array_keys($this->form) as $field) {
            $this->form[$field] = $designation->getAttribute($field) ?? '';
        }
        $this->reset('notice', 'actionError');
        $this->resetValidation();
    }

    public function save(): void
    {
        $user = auth()->user();
        $designation = $this->editingId === null ? null : $user->designations()->findOrFail($this->editingId);
        $this->reset('notice', 'actionError');
        foreach ($this->form as $key => $value) {
            if (is_string($value)) {
                $this->form[$key] = trim($value);
            }
        }
        if (is_string($this->form['designation_code'] ?? null)) {
            $this->form['designation_code'] = strtoupper($this->form['designation_code']);
        }
        $data = $this->validate([
            'form.designation_code' => ['required', 'string', 'max:50', 'regex:/^[A-Z0-9_-]+$/',
                Rule::unique('designations', 'normalized_code')->where('user_id', $user->id)->ignore($designation?->id)],
            'form.designation_name' => ['required', 'string', 'max:255'],
            'form.description' => ['nullable', 'string', 'max:5000'],
            'form.status' => ['required', 'boolean'],
        ], [
            'form.designation_code.unique' => 'This designation code is already in use, including in the bin.',
            'form.designation_code.regex' => 'Use letters, numbers, hyphens or underscores for the code.',
        ], [
            'form.designation_code' => 'designation code',
            'form.designation_name' => 'designation name',
        ]);

        try {
            if ($designation) {
                DB::transaction(fn () => $user->designations()->lockForUpdate()->findOrFail($designation->id)->update($data['form']));
            } else {
                $user->designations()->create($data['form']);
            }
        } catch (UniqueConstraintViolationException $exception) {
            if (! $user->designations()->withTrashed()->where('normalized_code', $data['form']['designation_code'])
                ->when($designation, fn ($query) => $query->whereKeyNot($designation->id))->exists()) {
                throw $exception;
            }
            $this->addError('form.designation_code', 'This designation code is already in use, including in the bin.');

            return;
        }
        $this->cancelEdit();
        $this->notice = $designation ? 'Designation updated.' : 'Designation created.';
        $this->resetPage();
    }

    public function moveToBin(int $id): void
    {
        $deleted = DB::transaction(function () use ($id) {
            $designation = auth()->user()->designations()->lockForUpdate()->findOrFail($id);
            if ($designation->employees()->exists()) {
                return false;
            }
            $designation->delete();

            return true;
        });
        $this->reset('notice', 'actionError');
        if (! $deleted) {
            $this->actionError = 'Move or reassign employees with this designation before moving it to the bin.';

            return;
        }
        if ($this->editingId === $id) {
            $this->cancelEdit();
        }
        $this->notice = 'Designation moved to the bin.';
        $this->resetPage();
    }

    public function restore(int $id): void
    {
        auth()->user()->designations()->onlyTrashed()->findOrFail($id)->restore();
        $this->reset('actionError');
        $this->notice = 'Designation restored.';
        $this->resetPage();
    }

    public function permanentlyDelete(int $id): void
    {
        $deleted = DB::transaction(function () use ($id) {
            $designation = auth()->user()->designations()->onlyTrashed()->lockForUpdate()->findOrFail($id);
            if ($designation->employees()->withTrashed()->exists()) {
                return false;
            }
            $designation->forceDelete();

            return true;
        });
        $this->reset('notice', 'actionError');
        if (! $deleted) {
            $this->actionError = 'Permanently delete or reassign all employees with this designation first.';

            return;
        }
        $this->notice = 'Designation permanently deleted.';
        $this->resetPage();
    }

    public function render()
    {
        $user = auth()->user();
        $search = trim($this->search);
        $query = $user->designations()->orderBy('designation_name')->orderBy('id');
        if ($this->showBin) {
            $query->onlyTrashed();
        }
        if ($search !== '') {
            $query->where(fn ($query) => $query->where('designation_code', 'like', '%'.$search.'%')
                ->orWhere('designation_name', 'like', '%'.$search.'%'));
        }
        $fields = ['id', 'designation_code', 'designation_name', 'status'];
        if ($search === '' && Paginator::resolveCurrentPage() === 1) {
            $cached = Cache::remember(Designation::listCacheKey($user->id, $this->showBin), 300, function () use ($query, $fields) {
                $page = $query->paginate(10);

                return ['items' => collect($page->items())->map(fn (Designation $designation) => $designation->only($fields))->all(), 'total' => $page->total()];
            });
            $designations = new LengthAwarePaginator($cached['items'], $cached['total'], 10, 1, ['path' => Paginator::resolveCurrentPath()]);
        } else {
            $designations = $query->paginate(10)->through(fn (Designation $designation) => $designation->only($fields));
        }

        return view('livewire.designations', ['designations' => $designations]);
    }
}
