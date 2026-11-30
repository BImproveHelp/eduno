<?php

namespace App\Livewire;

use App\Models\Course;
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

class Courses extends Component
{
    use WithFileUploads;

    public array $form = [
        'department_id' => '', 'course_code' => '', 'course_name' => '', 'short_name' => '',
        'registration_under' => '', 'course_type' => '', 'duration' => '', 'duration_type' => '',
        'total_semesters' => '', 'course_fee' => '', 'admission_fee' => '', 'exam_fee' => '',
        'registration_fee' => '', 'seat_capacity' => '', 'description' => '', 'status' => true,
    ];

    public $image = null;

    public $brochure = null;

    public string $tab = 'list';

    public bool $showBin = false;

    public string $notice = '';

    public string $actionError = '';

    #[Locked]
    public ?int $editingId = null;

    public function boot(): void
    {
        abort_unless(auth()->user()?->cachedOrganisation() !== null, 403);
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
        $this->dispatch('course-table-refresh', bin: $bin);
    }

    public function edit(int $id): void
    {
        $course = auth()->user()->courses()->findOrFail($id);
        $this->resetForm();
        $this->editingId = $course->id;
        foreach (array_keys($this->form) as $key) {
            $this->form[$key] = $course->getAttribute($key) ?? '';
        }
        $this->reset('notice', 'actionError');
        $this->tab = 'form';
    }

    private function resetForm(): void
    {
        $this->reset('form', 'image', 'brochure', 'editingId');
        $this->resetValidation();
    }

    public function save(): void
    {
        $user = auth()->user();
        $course = $this->editingId === null ? null : $user->courses()->findOrFail($this->editingId);
        $this->reset('notice', 'actionError');

        foreach ($this->form as $key => $value) {
            if (is_string($value) && $key !== 'course_code') {
                $this->form[$key] = trim($value);
            }
        }
        if (is_string($this->form['course_code'] ?? null)) {
            $this->form['course_code'] = strtoupper($this->form['course_code']);
        }
        foreach (['admission_fee', 'exam_fee', 'registration_fee'] as $fee) {
            if (($this->form[$fee] ?? null) === '' || ($this->form[$fee] ?? null) === null) {
                $this->form[$fee] = '0';
            }
        }

        $amount = ['required', 'numeric', 'min:0', 'max:99999999.99', 'regex:/^\d{1,8}(\.\d{1,2})?$/'];
        $data = $this->validate([
            'form.department_id' => ['required', 'integer', Rule::exists('departments', 'id')->where('user_id', $user->id)->whereNull('deleted_at')],
            'form.course_code' => ['required', 'string', 'max:50', 'regex:/^[A-Z0-9_-]+$/', Rule::unique('courses', 'active_code')->where('user_id', $user->id)->ignore($course?->id)],
            'form.course_name' => ['required', 'string', 'max:255'],
            'form.short_name' => ['required', 'string', 'max:100'],
            'form.registration_under' => ['required', 'string', 'max:255'],
            'form.course_type' => ['required', 'string', 'max:100'],
            'form.duration' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'form.duration_type' => ['required', Rule::in(['days', 'months', 'years'])],
            'form.total_semesters' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'form.course_fee' => $amount,
            'form.admission_fee' => $amount,
            'form.exam_fee' => $amount,
            'form.registration_fee' => $amount,
            'form.seat_capacity' => ['nullable', 'integer', 'min:1', 'max:2147483647'],
            'form.description' => ['nullable', 'string', 'max:5000'],
            'form.status' => ['required', 'boolean'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:max_width=5000,max_height=5000'],
            'brochure' => ['nullable', 'file', 'mimes:pdf', 'max:2048'],
        ], [
            'form.course_code.unique' => 'This course code is already in use.',
            'form.course_code.regex' => 'Use letters, numbers, hyphens or underscores without spaces.',
        ], [
            'form.department_id' => 'department', 'form.course_code' => 'course code',
            'form.course_name' => 'course name', 'form.short_name' => 'short name',
            'form.registration_under' => 'registration under', 'form.course_type' => 'course type',
            'form.duration' => 'duration', 'form.duration_type' => 'duration type',
            'form.total_semesters' => 'total semesters', 'form.course_fee' => 'course fee',
            'form.admission_fee' => 'admission fee', 'form.exam_fee' => 'exam fee',
            'form.registration_fee' => 'registration fee', 'form.seat_capacity' => 'seat capacity',
            'form.description' => 'description', 'image' => 'course image', 'brochure' => 'course brochure',
        ]);
        if ($data['form']['seat_capacity'] === '') {
            $data['form']['seat_capacity'] = null;
        }
        $newFiles = [];
        $oldFiles = [];

        try {
            if ($this->image) {
                $encoded = (new ImageManager(Driver::class))->read($this->image->getRealPath())
                    ->scaleDown(1600, 1600)->toWebp(85);
                $path = 'course-images/'.Str::uuid().'.webp';
                if (! Storage::disk('local')->put($path, (string) $encoded)) {
                    throw new RuntimeException('The course image could not be stored.');
                }
                $newFiles[] = $path;
                $data['form']['course_image'] = $path;
            }
            if ($this->brochure) {
                $path = $this->brochure->store('course-brochures', 'local');
                if ($path === false) {
                    throw new RuntimeException('The course brochure could not be stored.');
                }
                $newFiles[] = $path;
                $data['form']['course_brochure'] = $path;
            }

            DB::transaction(function () use ($user, $data, $course, &$oldFiles) {
                if (! $user->departments()->lockForUpdate()->find($data['form']['department_id'])) {
                    throw ValidationException::withMessages(['form.department_id' => 'This department is no longer available.']);
                }
                if ($course) {
                    $current = $user->courses()->lockForUpdate()->findOrFail($course->id);
                    if ($current->semesters()->where('number', '>', $data['form']['total_semesters'])->exists()) {
                        throw ValidationException::withMessages([
                            'form.total_semesters' => 'Remove or renumber the semesters above this total before reducing it.',
                        ]);
                    }
                    foreach (['course_image', 'course_brochure'] as $field) {
                        if (isset($data['form'][$field]) && $current->getAttribute($field)) {
                            $oldFiles[] = $current->getAttribute($field);
                        }
                    }
                    $current->update($data['form']);
                } else {
                    $user->courses()->create($data['form']);
                }
            });
        } catch (Throwable $exception) {
            foreach ($newFiles as $path) {
                if (! Storage::disk('local')->delete($path)) {
                    report(new RuntimeException('An unused course attachment could not be removed.'));
                }
            }
            if ($exception instanceof UniqueConstraintViolationException && $this->codeExists($data['form']['course_code'], $course?->id)) {
                $this->addError('form.course_code', 'This course code is already in use.');

                return;
            }
            throw $exception;
        }

        foreach ($oldFiles as $path) {
            if (! Storage::disk('local')->delete($path)) {
                throw new RuntimeException('The course was saved, but an old attachment could not be removed.');
            }
        }
        $this->resetForm();
        $this->tab = 'list';
        $this->showBin = false;
        $this->notice = $course ? 'Course updated.' : 'Course created.';
        $this->dispatch('course-table-refresh', bin: false);
    }

    public function moveToBin(int $id): void
    {
        $this->reset('notice', 'actionError');
        $deleted = DB::transaction(function () use ($id) {
            $course = auth()->user()->courses()->lockForUpdate()->findOrFail($id);
            if ($this->hasClassSetup($course)) {
                return false;
            }
            $course->delete();

            return true;
        });
        if (! $deleted) {
            $this->actionError = 'Move or delete the classes and semesters for this course before moving it to the bin.';

            return;
        }
        $this->notice = 'Course moved to the bin.';
        $this->dispatch('course-table-refresh', bin: $this->showBin);
    }

    public function restore(int $id): void
    {
        $user = auth()->user();
        $course = $user->courses()->onlyTrashed()->findOrFail($id);
        $this->reset('notice', 'actionError');
        if ($this->codeExists($course->course_code)) {
            $this->actionError = 'This course cannot be restored because its code is already in use.';

            return;
        }
        try {
            $restored = DB::transaction(function () use ($user, $course) {
                if (! $user->departments()->lockForUpdate()->find($course->department_id)) {
                    return false;
                }
                $user->courses()->onlyTrashed()->lockForUpdate()->findOrFail($course->id)->restore();

                return true;
            });
        } catch (UniqueConstraintViolationException $exception) {
            if (! $this->codeExists($course->course_code)) {
                throw $exception;
            }
            $this->actionError = 'This course cannot be restored because its code is already in use.';

            return;
        }
        if (! $restored) {
            $this->actionError = 'Restore the department before restoring this course.';

            return;
        }
        $this->notice = 'Course restored.';
        $this->dispatch('course-table-refresh', bin: $this->showBin);
    }

    public function permanentlyDelete(int $id): void
    {
        $this->reset('notice', 'actionError');
        $paths = DB::transaction(function () use ($id) {
            $course = auth()->user()->courses()->onlyTrashed()->lockForUpdate()->findOrFail($id);
            if ($this->hasClassSetup($course)) {
                return null;
            }
            $paths = array_filter([$course->course_image, $course->course_brochure]);
            $course->forceDelete();

            return $paths;
        });
        if ($paths === null) {
            $this->actionError = 'Move or delete the classes and semesters for this course before permanently deleting it.';

            return;
        }
        foreach ($paths as $path) {
            if (! Storage::disk('local')->delete($path)) {
                throw new RuntimeException('The course was deleted, but an attachment could not be removed.');
            }
        }
        $this->reset('actionError');
        $this->notice = 'Course permanently deleted.';
        $this->dispatch('course-table-refresh', bin: $this->showBin);
    }

    private function hasClassSetup(Course $course): bool
    {
        return $course->academicClasses()->exists() || $course->semesters()->exists();
    }

    private function codeExists(string $code, ?int $exceptId = null): bool
    {
        return auth()->user()->courses()->where('active_code', strtoupper($code))
            ->when($exceptId !== null, fn ($query) => $query->whereKeyNot($exceptId))->exists();
    }

    public function render()
    {
        return view('livewire.courses', [
            'departments' => auth()->user()->departments()->orderBy('department_name')->get(['id', 'department_name']),
            'editingCourse' => $this->editingId === null ? null : auth()->user()->courses()->findOrFail($this->editingId),
        ]);
    }
}
