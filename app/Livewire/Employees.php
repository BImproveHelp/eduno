<?php

namespace App\Livewire;

use App\Models\Employee;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;
use RuntimeException;
use Throwable;

class Employees extends Component
{
    use WithFileUploads;

    public array $form = [
        'category' => '', 'employee_code' => '', 'first_name' => '', 'middle_name' => '', 'last_name' => '',
        'gender' => '', 'date_of_birth' => '', 'department_id' => '', 'designation_id' => '',
        'employment_type' => 'permanent', 'joining_date' => '', 'qualification' => '', 'experience' => '',
        'email' => '', 'phone' => '', 'alternative_phone' => '', 'current_address' => '', 'permanent_address' => '',
        'status' => 'active',
    ];

    public $photo = null;

    public $resume = null;

    #[Locked]
    public string $category;

    #[Locked]
    public ?int $editingId = null;

    public string $tab = 'list';

    public string $formSection = 'personal';

    public bool $showBin = false;

    public string $notice = '';

    public string $actionError = '';

    public function mount(string $category): void
    {
        abort_unless(in_array($category, Employee::CATEGORIES, true), 404);
        $this->category = $category;
    }

    public function boot(): void
    {
        abort_unless(auth()->user()?->cachedOrganisation() !== null, 403);
    }

    private function resetForm(): void
    {
        $this->reset('form', 'photo', 'resume', 'editingId', 'formSection');
        $this->form['category'] = $this->category;
        if ($this->category === 'contractual') {
            $this->form['employment_type'] = 'contract';
        }
        $this->resetValidation();
    }

    public function create(): void
    {
        $this->resetForm();
        $this->reset('notice', 'actionError');
        $this->tab = 'form';
    }

    public function showList(bool $bin = false): void
    {
        $this->resetForm();
        $this->reset('notice', 'actionError');
        $this->tab = 'list';
        $this->showBin = $bin;
        $this->dispatch('employee-table-refresh', bin: $bin);
    }

    public function showSection(string $section): void
    {
        abort_unless(in_array($section, ['personal', 'official', 'contact', 'photo'], true), 404);
        $this->formSection = $section;
    }

    public function edit(int $id): void
    {
        $employee = auth()->user()->employees()->where('category', $this->category)->findOrFail($id);
        $this->resetForm();
        $this->editingId = $employee->id;
        foreach (array_keys($this->form) as $key) {
            $this->form[$key] = $employee->getAttribute($key) ?? '';
        }
        $this->reset('notice', 'actionError');
        $this->tab = 'form';
    }

    public function save(): void
    {
        $user = auth()->user();
        $employee = $this->editingId === null ? null : $user->employees()->where('category', $this->category)->findOrFail($this->editingId);
        $this->reset('notice', 'actionError');
        foreach ($this->form as $key => $value) {
            if (is_string($value)) {
                $this->form[$key] = trim($value);
            }
        }
        if (is_string($this->form['employee_code'] ?? null)) {
            $this->form['employee_code'] = strtoupper($this->form['employee_code']);
        }
        try {
            $data = $this->validate([
                'form.category' => ['required', Rule::in(Employee::CATEGORIES)],
                'form.employee_code' => ['required', 'string', 'max:50', 'regex:/^[A-Z0-9_-]+$/',
                    Rule::unique('employees', 'normalized_code')->where('user_id', $user->id)->ignore($employee?->id)],
                'form.first_name' => ['required', 'string', 'max:255'],
                'form.middle_name' => ['nullable', 'string', 'max:255'],
                'form.last_name' => ['required', 'string', 'max:255'],
                'form.gender' => ['nullable', Rule::in(['male', 'female', 'other'])],
                'form.date_of_birth' => ['nullable', 'date', 'before_or_equal:today'],
                'form.department_id' => ['required', 'integer', Rule::exists('departments', 'id')->where('user_id', $user->id)->whereNull('deleted_at')],
                'form.designation_id' => ['required', 'integer', Rule::exists('designations', 'id')->where('user_id', $user->id)->whereNull('deleted_at')],
                'form.employment_type' => ['required', Rule::in(['permanent', 'contract', 'guest', 'part_time'])],
                'form.joining_date' => ['required', 'date'],
                'form.qualification' => ['nullable', 'string', 'max:255'],
                'form.experience' => ['nullable', 'string', 'max:255'],
                'form.email' => ['nullable', 'email', 'max:255'],
                'form.phone' => ['required', 'string', 'regex:/^\+?[0-9]{7,15}$/'],
                'form.alternative_phone' => ['nullable', 'string', 'regex:/^\+?[0-9]{7,15}$/'],
                'form.current_address' => ['nullable', 'string', 'max:5000'],
                'form.permanent_address' => ['nullable', 'string', 'max:5000'],
                'form.status' => ['required', Rule::in(['active', 'inactive', 'resigned', 'terminated'])],
                'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:max_width=5000,max_height=5000'],
                'resume' => [$employee?->resume ? 'nullable' : 'required', 'file', 'mimes:pdf,docx', 'extensions:pdf,docx', 'max:2048'],
            ], [
                'form.employee_code.unique' => 'This employee code is already in use, including in the bin.',
                'form.employee_code.regex' => 'Use letters, numbers, hyphens or underscores for the code.',
                'form.phone.regex' => 'Enter 7 to 15 digits, optionally starting with +.',
                'form.alternative_phone.regex' => 'Enter 7 to 15 digits, optionally starting with +.',
            ], [
                'form.category' => 'employee category', 'form.employee_code' => 'employee code',
                'form.first_name' => 'first name', 'form.middle_name' => 'middle name',
                'form.last_name' => 'last name', 'form.date_of_birth' => 'date of birth',
                'form.department_id' => 'department',
                'form.designation_id' => 'designation', 'form.joining_date' => 'joining date',
                'form.employment_type' => 'employment type', 'form.phone' => 'phone',
                'form.alternative_phone' => 'alternative phone', 'form.email' => 'email',
                'form.current_address' => 'current address', 'form.permanent_address' => 'permanent address',
                'form.status' => 'status',
            ]);
        } catch (ValidationException $exception) {
            $this->showFirstErrorSection($exception);
            throw $exception;
        }
        foreach ($data['form'] as $key => $value) {
            if ($value === '') {
                $data['form'][$key] = null;
            }
        }
        $newPaths = [];
        $oldPaths = [];
        try {
            if ($this->photo) {
                $encoded = (new ImageManager(Driver::class))->read($this->photo->getRealPath())
                    ->scaleDown(1600, 1600)->toWebp(85);
                $path = 'employee-photos/'.Str::uuid().'.webp';
                if (! Storage::disk('local')->put($path, (string) $encoded)) {
                    throw new RuntimeException('The employee photo could not be stored.');
                }
                $newPaths[] = $path;
                $data['form']['photo'] = $path;
            }
            if ($this->resume) {
                $path = $this->resume->store('employee-resumes', 'local');
                if ($path === false) {
                    throw new RuntimeException('The employee resume could not be stored.');
                }
                $newPaths[] = $path;
                $data['form']['resume'] = $path;
            }
            DB::transaction(function () use ($user, $data, $employee, &$oldPaths) {
                if (! $user->departments()->lockForUpdate()->find($data['form']['department_id'])) {
                    throw ValidationException::withMessages(['form.department_id' => 'This department is no longer available.']);
                }
                if (! $user->designations()->lockForUpdate()->find($data['form']['designation_id'])) {
                    throw ValidationException::withMessages(['form.designation_id' => 'This designation is no longer available.']);
                }
                if ($employee) {
                    $current = $user->employees()->where('category', $this->category)->lockForUpdate()->findOrFail($employee->id);
                    foreach (['photo', 'resume'] as $field) {
                        if (isset($data['form'][$field]) && $current->getAttribute($field)) {
                            $oldPaths[] = $current->getAttribute($field);
                        }
                    }
                    $current->update($data['form']);
                } else {
                    $user->employees()->create($data['form']);
                }
            });
        } catch (Throwable $exception) {
            foreach ($newPaths as $path) {
                if (! Storage::disk('local')->delete($path)) {
                    report(new RuntimeException('An unused employee attachment could not be removed.'));
                }
            }
            if ($exception instanceof UniqueConstraintViolationException && $this->codeExists($data['form']['employee_code'], $employee?->id)) {
                $this->formSection = 'personal';
                $this->addError('form.employee_code', 'This employee code is already in use, including in the bin.');

                return;
            }
            if ($exception instanceof ValidationException) {
                $this->showFirstErrorSection($exception);
            }
            throw $exception;
        }
        foreach ($oldPaths as $path) {
            if (! Storage::disk('local')->delete($path)) {
                throw new RuntimeException('The employee was saved, but an old attachment could not be removed.');
            }
        }
        $this->resetForm();
        $this->tab = 'list';
        $this->showBin = false;
        $this->notice = $employee ? 'Employee updated.' : 'Employee created.';
        if ($data['form']['category'] !== $this->category) {
            $labels = ['teaching' => 'Teachers', 'non_teaching' => 'Non-Teaching Staff', 'contractual' => 'Contract Staff'];
            $this->notice .= ' This employee now appears under '.$labels[$data['form']['category']].'.';
        }
        $this->dispatch('employee-table-refresh', bin: false);
    }

    private function showFirstErrorSection(ValidationException $exception): void
    {
        $fields = array_keys($exception->errors());
        if (in_array('photo', $fields, true) || in_array('resume', $fields, true)) {
            $this->formSection = 'photo';
        }
        foreach ([
            'personal' => ['category', 'employee_code', 'first_name', 'middle_name', 'last_name', 'gender', 'date_of_birth'],
            'official' => ['department_id', 'designation_id', 'employment_type', 'joining_date', 'qualification', 'experience', 'status'],
            'contact' => ['email', 'phone', 'alternative_phone', 'current_address', 'permanent_address'],
        ] as $section => $names) {
            foreach ($names as $name) {
                if (in_array('form.'.$name, $fields, true)) {
                    $this->formSection = $section;

                    return;
                }
            }
        }
    }

    public function moveToBin(int $id): void
    {
        auth()->user()->employees()->where('category', $this->category)->findOrFail($id)->delete();
        $this->reset('actionError');
        $this->notice = 'Employee moved to the bin.';
        $this->dispatch('employee-table-refresh', bin: $this->showBin);
    }

    public function restore(int $id): void
    {
        $user = auth()->user();
        $employee = $user->employees()->onlyTrashed()->where('category', $this->category)->findOrFail($id);
        $result = DB::transaction(function () use ($user, $employee) {
            if (! $user->departments()->lockForUpdate()->find($employee->department_id)) {
                return 'Restore the department before restoring this employee.';
            }
            if (! $user->designations()->lockForUpdate()->find($employee->designation_id)) {
                return 'Restore the designation before restoring this employee.';
            }
            $user->employees()->onlyTrashed()->where('category', $this->category)->lockForUpdate()->findOrFail($employee->id)->restore();

            return null;
        });
        $this->reset('notice', 'actionError');
        if ($result !== null) {
            $this->actionError = $result;

            return;
        }
        $this->notice = 'Employee restored.';
        $this->dispatch('employee-table-refresh', bin: $this->showBin);
    }

    public function permanentlyDelete(int $id): void
    {
        $paths = DB::transaction(function () use ($id) {
            $employee = auth()->user()->employees()->onlyTrashed()->where('category', $this->category)->lockForUpdate()->findOrFail($id);
            if (auth()->user()->inventoryAssignments()->where('employee_id', $employee->id)->exists()) {
                return null;
            }
            $paths = array_filter([$employee->photo, $employee->resume]);
            $employee->forceDelete();

            return $paths;
        });
        if ($paths === null) {
            $this->reset('notice');
            $this->actionError = 'Remove or reassign the employee inventory assignments before permanent deletion.';

            return;
        }
        foreach ($paths as $path) {
            if (! Storage::disk('local')->delete($path)) {
                throw new RuntimeException('The employee was deleted, but an attachment could not be removed.');
            }
        }
        $this->reset('actionError');
        $this->notice = 'Employee permanently deleted.';
        $this->dispatch('employee-table-refresh', bin: $this->showBin);
    }

    private function codeExists(string $code, ?int $exceptId): bool
    {
        return auth()->user()->employees()->withTrashed()->where('normalized_code', strtoupper($code))
            ->when($exceptId !== null, fn ($query) => $query->whereKeyNot($exceptId))->exists();
    }

    public function render()
    {
        return view('livewire.employees', [
            'departments' => $this->tab === 'form' ? auth()->user()->departments()->orderBy('department_name')->get(['id', 'department_name']) : collect(),
            'designations' => $this->tab === 'form' ? auth()->user()->designations()->orderBy('designation_name')->get(['id', 'designation_name']) : collect(),
            'editingEmployee' => $this->editingId === null ? null : auth()->user()->employees()->where('category', $this->category)->findOrFail($this->editingId),
        ]);
    }
}
