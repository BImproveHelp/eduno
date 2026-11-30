<?php

use App\Models\Department;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    public array $form = [
        'department_code' => '',
        'department_name' => '',
        'short_name' => '',
        'department_type' => '',
        'description' => '',
        'head_of_department' => '',
        'contact_email' => '',
        'contact_phone' => '',
        'office_location' => '',
        'status' => true,
    ];

    public string $search = '';

    public bool $showBin = false;

    public string $notice = '';

    public string $actionError = '';

    #[Locked]
    public ?int $editingId = null;

    public function boot(): void
    {
        abort_unless(auth()->user()?->cachedOrganisation(), 403);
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

    public function edit(int $id): void
    {
        $department = auth()->user()->departments()->findOrFail($id);
        $this->editingId = $department->id;
        foreach (array_keys($this->form) as $field) {
            $this->form[$field] = $department->getAttribute($field) ?? '';
        }
        $this->reset('notice', 'actionError');
        $this->resetValidation();
    }

    public function cancelEdit(): void
    {
        $this->reset('editingId', 'form');
        $this->resetValidation();
    }

    public function save(): void
    {
        $user = auth()->user();
        $department = $this->editingId === null ? null : $user->departments()->findOrFail($this->editingId);
        $this->reset('notice', 'actionError');

        foreach ($this->form as $key => $value) {
            if (is_string($value)) {
                $this->form[$key] = trim($value);
            }
        }
        if (is_string($this->form['department_code'] ?? null)) {
            $this->form['department_code'] = strtoupper($this->form['department_code']);
        }

        $data = $this->validate([
            'form.department_code' => [
                'required', 'string', 'max:50', 'regex:/^[A-Z0-9_-]+$/',
                Rule::unique('departments', 'active_code')->where('user_id', $user->id)->ignore($department?->id),
            ],
            'form.department_name' => ['required', 'string', 'max:255'],
            'form.department_type' => ['required', Rule::in(['Academic', 'Admin', 'Support'])],
            'form.short_name' => ['nullable', 'string', 'max:100'],
            'form.description' => ['nullable', 'string', 'max:5000'],
            'form.head_of_department' => ['nullable', 'string', 'max:255'],
            'form.contact_email' => ['nullable', 'email', 'max:255'],
            'form.contact_phone' => ['nullable', 'string', 'regex:/^\+?[0-9]{7,15}$/'],
            'form.office_location' => ['nullable', 'string', 'max:255'],
            'form.status' => ['required', 'boolean'],
        ], [
            'form.department_code.unique' => 'This department code is already in use.',
            'form.department_code.regex' => 'Use letters, numbers, hyphens or underscores for the code.',
            'form.contact_phone.regex' => 'Enter 7 to 15 digits, optionally starting with +.',
        ], [
            'form.department_code' => 'department code',
            'form.department_name' => 'department name',
            'form.department_type' => 'department type',
            'form.short_name' => 'short name',
            'form.head_of_department' => 'head of department',
            'form.contact_email' => 'contact email',
            'form.contact_phone' => 'contact phone',
            'form.office_location' => 'office location',
            'form.description' => 'description',
        ]);

        try {
            if ($department) {
                $department->update($data['form']);
            } else {
                $user->departments()->create($data['form']);
            }
        } catch (UniqueConstraintViolationException $exception) {
            if (! $this->codeExists($data['form']['department_code'], $department?->id)) {
                throw $exception;
            }

            $this->addError('form.department_code', 'This department code is already in use.');

            return;
        }

        $this->cancelEdit();
        $this->notice = $department ? 'Department updated.' : 'Department created.';
        $this->resetPage();
    }

    public function moveToBin(int $id): void
    {
        $blocked = DB::transaction(function () use ($id) {
            $department = auth()->user()->departments()->lockForUpdate()->findOrFail($id);
            if ($department->courses()->exists()) {
                return 'Move or delete the courses in this department before moving it to the bin.';
            }
            if ($department->employees()->exists()) {
                return 'Move or reassign employees in this department before moving it to the bin.';
            }
            $department->delete();

            return null;
        });
        if ($blocked !== null) {
            $this->reset('notice');
            $this->actionError = $blocked;

            return;
        }
        if ($this->editingId === $id) {
            $this->cancelEdit();
        }
        $this->reset('actionError');
        $this->notice = 'Department moved to the bin.';
        $this->resetPage();
    }

    public function restore(int $id): void
    {
        $department = auth()->user()->departments()->onlyTrashed()->findOrFail($id);
        $this->reset('notice', 'actionError');

        if ($this->codeExists($department->department_code)) {
            $this->actionError = 'This department cannot be restored because its code is already in use.';

            return;
        }

        try {
            $department->restore();
        } catch (UniqueConstraintViolationException $exception) {
            if (! $this->codeExists($department->department_code)) {
                throw $exception;
            }

            $this->actionError = 'This department cannot be restored because its code is already in use.';

            return;
        }

        $this->notice = 'Department restored.';
        $this->resetPage();
    }

    public function permanentlyDelete(int $id): void
    {
        $blocked = DB::transaction(function () use ($id) {
            $department = auth()->user()->departments()->onlyTrashed()->lockForUpdate()->findOrFail($id);
            if ($department->courses()->withTrashed()->exists()) {
                return 'Permanently delete or reassign the courses in this department first.';
            }
            if ($department->employees()->withTrashed()->exists()) {
                return 'Permanently delete or reassign employees in this department first.';
            }
            if (auth()->user()->inventoryAssignments()->where('department_id', $department->id)->exists()) {
                return 'Remove or reassign the department inventory assignments before permanent deletion.';
            }
            $department->forceDelete();

            return null;
        });
        if ($blocked !== null) {
            $this->reset('notice');
            $this->actionError = $blocked;

            return;
        }
        $this->reset('actionError');
        $this->notice = 'Department permanently deleted.';
        $this->resetPage();
    }

    private function codeExists(string $code, ?int $exceptId = null): bool
    {
        return auth()->user()->departments()->where('active_code', strtoupper($code))
            ->when($exceptId !== null, fn ($query) => $query->whereKeyNot($exceptId))
            ->exists();
    }

    public function departments(): LengthAwarePaginator
    {
        $user = auth()->user();
        $search = trim($this->search);
        $query = $user->departments()->orderBy('department_name')->orderBy('id');
        if ($this->showBin) {
            $query->onlyTrashed();
        }
        if ($search !== '') {
            $query->where(function ($query) use ($search) {
                $query->where('department_name', 'like', '%'.$search.'%')
                    ->orWhere('department_code', 'like', '%'.$search.'%');
            });
        }

        $fields = ['id', 'department_code', 'department_name', 'department_type', 'status'];
        if ($search === '' && Paginator::resolveCurrentPage() === 1) {
            $cached = Cache::remember(Department::firstPageCacheKey($user->id, $this->showBin), 300, function () use ($query, $fields) {
                $page = $query->paginate(10);

                return [
                    'items' => collect($page->items())->map(fn (Department $department) => $department->only($fields))->all(),
                    'total' => $page->total(),
                ];
            });

            return new LengthAwarePaginator($cached['items'], $cached['total'], 10, 1, [
                'path' => Paginator::resolveCurrentPath(),
            ]);
        }

        return $query->paginate(10)->through(fn (Department $department) => $department->only($fields));
    }
};
?>

<div class="flex w-full flex-col gap-6">
    <p class="text-gray-600">Manage departments and restore or permanently delete departments from the bin.</p>
    @if ($notice)
        <p role="status" class="rounded border border-gray-300 p-4 text-sm text-gray-600">{{ $notice }}</p>
    @endif
    @if ($actionError)
        <p role="alert" class="rounded border border-red-600 p-4 text-sm text-red-600">{{ $actionError }}</p>
    @endif

    @if (! $showBin)
        <form wire:submit="save" novalidate class="flex flex-col gap-4 rounded border border-gray-300 p-4 sm:p-6">
            <h2 class="text-xl font-semibold">{{ $editingId ? 'Edit department' : 'Add department' }}</h2>
            <p class="text-sm text-gray-600">Fields marked * are required.</p>
            <div class="grid gap-4 md:grid-cols-2">
                @foreach ([
                    'department_code' => ['Department code', 'text', 50, true],
                    'department_name' => ['Department name', 'text', 255, true],
                    'short_name' => ['Short name', 'text', 100, false],
                    'head_of_department' => ['Head of department', 'text', 255, false],
                    'contact_email' => ['Contact email', 'email', 255, false],
                    'contact_phone' => ['Contact phone', 'tel', 16, false],
                    'office_location' => ['Office location', 'text', 255, false],
                ] as $field => [$label, $type, $max, $required])
                    <div class="min-w-0" wire:key="field-{{ $field }}">
                        <label for="department-{{ $field }}" class="mb-1 block text-sm text-gray-600">{{ $label }} @if ($required) <span aria-hidden="true">*</span> @endif</label>
                        <input id="department-{{ $field }}" type="{{ $type }}" maxlength="{{ $max }}" wire:model="form.{{ $field }}" @required($required)
                            aria-describedby="{{ $field }}-error" @error('form.'.$field) aria-invalid="true" @enderror
                            class="w-full rounded border border-gray-300 p-2 focus:outline-2 focus:outline-offset-2 focus:outline-gray-500 aria-invalid:border-red-600">
                        <p id="{{ $field }}-error" role="alert" class="mt-1 text-xs text-red-600">@error('form.'.$field){{ $message }}@enderror</p>
                    </div>
                @endforeach
                <div class="min-w-0">
                    <label for="department-type" class="mb-1 block text-sm text-gray-600">Department type <span aria-hidden="true">*</span></label>
                    <select id="department-type" wire:model="form.department_type" required aria-describedby="department_type-error" @error('form.department_type') aria-invalid="true" @enderror
                        class="w-full rounded border border-gray-300 p-2 focus:outline-2 focus:outline-offset-2 focus:outline-gray-500 aria-invalid:border-red-600">
                        <option value="">Select type</option>
                        <option value="Academic">Academic</option>
                        <option value="Admin">Admin</option>
                        <option value="Support">Support</option>
                    </select>
                    <p id="department_type-error" role="alert" class="mt-1 text-xs text-red-600">@error('form.department_type'){{ $message }}@enderror</p>
                </div>
                <div class="min-w-0 md:col-span-2">
                    <label for="department-description" class="mb-1 block text-sm text-gray-600">Description</label>
                    <textarea id="department-description" wire:model="form.description" maxlength="5000" rows="3" aria-describedby="description-error" @error('form.description') aria-invalid="true" @enderror
                        class="w-full rounded border border-gray-300 p-2 focus:outline-2 focus:outline-offset-2 focus:outline-gray-500 aria-invalid:border-red-600"></textarea>
                    <p id="description-error" role="alert" class="mt-1 text-xs text-red-600">@error('form.description'){{ $message }}@enderror</p>
                </div>
                <div class="md:col-span-2">
                    <label for="department-status" class="inline-flex cursor-pointer items-center gap-3 text-sm text-gray-600">
                        <input id="department-status" type="checkbox" role="switch" wire:model="form.status" aria-describedby="status-error" @error('form.status') aria-invalid="true" @enderror class="peer sr-only">
                        <span aria-hidden="true" class="relative h-6 w-11 rounded-full bg-gray-300 peer-checked:bg-gray-600 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-gray-500 after:absolute after:top-1 after:left-1 after:size-4 after:rounded-full after:bg-white after:transition-transform peer-checked:after:translate-x-5"></span>
                        Active
                    </label>
                    <p id="status-error" role="alert" class="mt-1 text-xs text-red-600">@error('form.status'){{ $message }}@enderror</p>
                </div>
            </div>
            <div class="flex flex-wrap justify-end gap-4">
                @if ($editingId)
                    <button type="button" wire:click="cancelEdit" class="cursor-pointer text-sm underline underline-offset-4 hover:text-gray-600">Cancel</button>
                @endif
                <button type="submit" wire:loading.attr="disabled" wire:target="save" class="w-full cursor-pointer rounded border border-gray-300 bg-gray-100 p-2 hover:bg-gray-200 disabled:opacity-50 sm:w-auto">{{ $editingId ? 'Save changes' : 'Add department' }}</button>
            </div>
        </form>
    @endif

    <section class="flex min-w-0 flex-col gap-4 rounded border border-gray-300 p-4 sm:p-6" aria-labelledby="departments-heading">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="flex flex-wrap items-center gap-4">
                <h2 id="departments-heading" class="text-xl font-semibold">{{ $showBin ? 'Department bin' : 'Departments' }}</h2>
                <button type="button" wire:click="showList({{ $showBin ? 'false' : 'true' }})" class="cursor-pointer text-sm underline underline-offset-4 hover:text-gray-600">{{ $showBin ? 'Back to departments' : 'View bin' }}</button>
            </div>
            <div class="w-full sm:w-64">
                <label for="department-search" class="mb-1 block text-sm text-gray-600">Search by name or code</label>
                <input id="department-search" type="search" wire:model.live.debounce.300ms="search" maxlength="100" class="w-full rounded border border-gray-300 p-2 focus:outline-2 focus:outline-offset-2 focus:outline-gray-500">
            </div>
        </div>
        <p wire:loading wire:target="search, nextPage, previousPage, showList" role="status" class="text-sm text-gray-600">Loading departments...</p>
        @php($departments = $this->departments())
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-gray-300 text-gray-600">
                    <tr><th scope="col" class="p-3">Code</th><th scope="col" class="p-3">Department</th><th scope="col" class="p-3">Type</th><th scope="col" class="p-3">Status</th><th scope="col" class="p-3">Actions</th></tr>
                </thead>
                <tbody>
                    @forelse ($departments as $department)
                        <tr wire:key="department-{{ $department['id'] }}" class="border-b border-gray-300">
                            <td class="p-3">{{ $department['department_code'] }}</td>
                            <td class="p-3">{{ $department['department_name'] }}</td>
                            <td class="p-3">{{ $department['department_type'] }}</td>
                            <td class="p-3">{{ $department['status'] ? 'Active' : 'Inactive' }}</td>
                            <td class="p-3">
                                <div class="flex flex-wrap gap-3">
                                    @if ($showBin)
                                        <button type="button" wire:click="restore({{ $department['id'] }})" aria-label="Restore {{ $department['department_name'] }}" class="cursor-pointer underline underline-offset-4 hover:text-gray-600">Restore</button>
                                        <button type="button" wire:click="permanentlyDelete({{ $department['id'] }})" wire:confirm="Permanently delete this department? This cannot be undone." aria-label="Permanently delete {{ $department['department_name'] }}" class="cursor-pointer underline underline-offset-4 hover:text-gray-600">Delete permanently</button>
                                    @else
                                        <button type="button" wire:click="edit({{ $department['id'] }})" aria-label="Edit {{ $department['department_name'] }}" class="cursor-pointer underline underline-offset-4 hover:text-gray-600">Edit</button>
                                        <button type="button" wire:click="moveToBin({{ $department['id'] }})" wire:confirm="Move this department to the bin?" aria-label="Move {{ $department['department_name'] }} to bin" class="cursor-pointer underline underline-offset-4 hover:text-gray-600">Move to bin</button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="p-3 text-gray-600">No departments found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($departments->hasPages())
            <nav aria-label="Department pagination" class="flex flex-wrap items-center justify-between gap-4 text-sm">
                <span>Showing {{ $departments->firstItem() }} to {{ $departments->lastItem() }} of {{ $departments->total() }} departments</span>
                <div class="flex gap-2">
                    <button type="button" wire:click="previousPage" wire:loading.attr="disabled" @disabled($departments->onFirstPage()) class="rounded border border-gray-300 px-3 py-2 enabled:cursor-pointer enabled:hover:bg-gray-100 disabled:opacity-50">Previous</button>
                    <button type="button" wire:click="nextPage" wire:loading.attr="disabled" @disabled(! $departments->hasMorePages()) class="rounded border border-gray-300 px-3 py-2 enabled:cursor-pointer enabled:hover:bg-gray-100 disabled:opacity-50">Next</button>
                </div>
            </nav>
        @endif
    </section>
</div>
