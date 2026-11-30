<?php

namespace App\Livewire;

use App\Models\AcademicBatch;
use App\Models\AcademicClass;
use App\Models\AcademicSession;
use App\Models\CourseSemester;
use App\Models\Course;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class ClassManagement extends Component
{
    use WithPagination;

    private const RESOURCES = [
        'classes' => ['class', ['course_id']],
        'semesters' => ['semester', ['course_id']],
        'batches' => ['batch', ['academic_class_id', 'academic_session_id']],
        'sections' => ['section', ['academic_batch_id']],
    ];

    private const PARENTS = [
        'course_id' => ['Course', 'course', 'course_name', 'courses.index', []],
        'academic_class_id' => ['Class', 'academicClass', 'name', 'classes.index', ['course']],
        'academic_session_id' => ['Academic session', 'academicSession', 'start_year', 'academic-management.sessions', []],
        'academic_batch_id' => ['Batch', 'academicBatch', 'name', 'academic-management.batches', ['academicClass.course', 'academicSession']],
    ];

    #[Locked]
    public string $resource;

    #[Locked]
    public ?int $editingId = null;

    public array $form = [
        'course_id' => '', 'academic_class_id' => '', 'academic_session_id' => '', 'academic_batch_id' => '',
        'name' => '', 'number' => '',
    ];

    public string $search = '';

    public string $notice = '';

    public string $actionError = '';

    public function mount(string $resource): void
    {
        abort_unless(isset(self::RESOURCES[$resource]), 404);
        $this->resource = $resource;
    }

    public function boot(): void
    {
        abort_unless($this->owner()->cachedOrganisation() !== null, 403);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function cancelEdit(): void
    {
        $this->reset('form', 'editingId', 'notice', 'actionError');
        $this->resetValidation();
    }

    public function edit(int $id): void
    {
        $record = $this->records()->findOrFail($id);
        $this->cancelEdit();
        $this->editingId = $record->getKey();
        $fields = [...self::RESOURCES[$this->resource][1], 'name'];
        if ($this->resource === 'semesters') {
            $fields[] = 'number';
        }
        foreach ($fields as $field) {
            $this->form[$field] = $record->getAttribute($field) ?? '';
        }
    }

    public function save(): void
    {
        $this->reset('notice', 'actionError');
        [$label, $parents] = self::RESOURCES[$this->resource];
        $isSemester = $this->resource === 'semesters';
        if (\is_string($this->form['name'] ?? null)) {
            $this->form['name'] = trim($this->form['name']);
        }
        $rules = ['form.name' => [$isSemester ? 'nullable' : 'required', 'string', 'max:120']];
        $attributes = ['form.name' => $isSemester ? 'semester name' : $label.' name'];
        if ($isSemester) {
            $rules['form.number'] = ['required', 'integer', 'min:1', 'max:2147483647'];
            $attributes['form.number'] = 'semester number';
        }
        foreach ($parents as $field) {
            $rules['form.'.$field] = ['required', 'integer', 'min:1'];
            $attributes['form.'.$field] = strtolower(self::PARENTS[$field][0]);
        }
        $data = $this->validate($rules, [], $attributes)['form'];
        if (($data['name'] ?? '') === '') {
            $data['name'] = null;
        }
        $uniqueField = $isSemester ? 'number' : 'name';
        $uniqueValues = Arr::only($data, [...$parents, $uniqueField]);
        $duplicateMessage = ucfirst($label).' already exists for the selected '.($this->resource === 'batches' ? 'class and session.' : strtolower(self::PARENTS[$parents[0]][0]).'.');

        try {
            DB::transaction(function () use ($data, $parents, $isSemester, $uniqueField, $uniqueValues, $duplicateMessage) {
                foreach ($parents as $field) {
                    $parent = $this->parentRecords($field)->lockForUpdate()->find($data[$field]);
                    if ($parent === null) {
                        throw ValidationException::withMessages([
                            'form.'.$field => 'Select an available '.strtolower(self::PARENTS[$field][0]).'.',
                        ]);
                    }
                    if ($isSemester && $parent instanceof Course && $data['number'] > $parent->total_semesters) {
                        throw ValidationException::withMessages([
                            'form.number' => 'The selected course allows up to '.$parent->total_semesters.' semesters.',
                        ]);
                    }
                }

                $record = $this->editingId === null ? null : $this->records()->lockForUpdate()->findOrFail($this->editingId);
                if ($this->duplicateExists($uniqueValues)) {
                    throw ValidationException::withMessages(['form.'.$uniqueField => $duplicateMessage]);
                }
                if ($record === null) {
                    $this->records()->create($data);
                } else {
                    $record->update($data);
                }
            });
        } catch (UniqueConstraintViolationException $exception) {
            if (! $this->duplicateExists($uniqueValues)) {
                throw $exception;
            }
            $this->addError('form.'.$uniqueField, $duplicateMessage);

            return;
        }

        $message = ucfirst($label).($this->editingId === null ? ' added.' : ' updated.');
        $this->cancelEdit();
        $this->notice = $message;
        Cache::forget($this->cacheKey());
        $this->resetPage();
    }

    public function delete(int $id): void
    {
        $this->reset('notice', 'actionError');
        $blocked = DB::transaction(function () use ($id) {
            $record = $this->records()->lockForUpdate()->findOrFail($id);
            if ($record instanceof AcademicClass && $record->batches()->exists()) {
                return 'Move or delete its batches before deleting this class.';
            }
            if ($record instanceof AcademicBatch && $record->sections()->exists()) {
                return 'Move or delete its sections before deleting this batch.';
            }
            if ($record instanceof CourseSemester && $record->courseSubjects()->exists()) {
                return 'Remove its subject mappings before deleting this semester.';
            }
            if ($record instanceof CourseSemester && $record->syllabi()->exists()) {
                return 'Remove its syllabus before deleting this semester.';
            }
            if ($record instanceof CourseSemester && $record->outcomes()->exists()) {
                return 'Remove its outcomes before deleting this semester.';
            }
            if ($record instanceof CourseSemester && $record->units()->exists()) {
                return 'Remove its units before deleting this semester.';
            }
            $record->delete();

            return null;
        });
        if ($blocked !== null) {
            $this->actionError = $blocked;

            return;
        }
        if ($this->editingId === $id) {
            $this->cancelEdit();
        }
        $this->notice = ucfirst(self::RESOURCES[$this->resource][0]).' deleted.';
        Cache::forget($this->cacheKey());
        $this->resetPage();
    }

    public function render(): View
    {
        [$label, $parents] = self::RESOURCES[$this->resource];
        $isSemester = $this->resource === 'semesters';
        $formParents = [];
        $with = [];

        foreach ($parents as $field) {
            [$title, $relation, $orderBy, $route, $details] = self::PARENTS[$field];
            $with = [...$with, ...($details === [] ? [$relation] : array_map(fn (string $detail) => $relation.'.'.$detail, $details))];
            $formParents[$field] = [
                'label' => $title,
                'route' => $route,
                'options' => $this->parentRecords($field)->with($details)->orderBy($orderBy)->orderBy('id')
                    ->get()->mapWithKeys(fn (Model $parent) => [$parent->getKey() => $this->parentLabel($parent)])->all(),
            ];
        }

        return view('livewire.class-management', [
            'label' => $label,
            'title' => ucfirst($this->resource),
            'isSemester' => $isSemester,
            'formParents' => $formParents,
            'records' => $this->page($with)->through(fn (Model $record) => [
                'id' => $record->getKey(),
                'name' => $record->getAttribute('name'),
                'number' => $isSemester ? $record->getAttribute('number') : null,
                'parents' => array_map(fn (string $field) => $this->parentLabel($record->getRelation(self::PARENTS[$field][1])), $parents),
            ]),
        ]);
    }

    private function page(array $with): LengthAwarePaginator
    {
        $search = trim($this->search);
        $isSemester = $this->resource === 'semesters';
        $query = $this->records()->orderBy($isSemester ? 'number' : 'name')->orderBy('id');
        if ($search !== '') {
            $query->where(function ($query) use ($search, $isSemester) {
                $query->whereLike('name', '%'.$search.'%');
                if ($isSemester && ctype_digit($search) && \strlen($search) <= 10 && (int) $search <= 2147483647) {
                    $query->orWhere('number', (int) $search);
                }
            });
        }
        if ($search !== '' || Paginator::resolveCurrentPage() !== 1) {
            return $query->with($with)->paginate(10);
        }
        $cached = Cache::remember($this->cacheKey(), 300, function () use ($query) {
            $page = $query->paginate(10);

            return [
                'items' => $page->getCollection()->map(fn (Model $record) => $record->getAttributes())->all(),
                'total' => $page->total(),
            ];
        });
        $items = $query->getModel()->newQuery()->hydrate($cached['items'])->load($with);

        return new LengthAwarePaginator($items, $cached['total'], 10, 1, ['path' => Paginator::resolveCurrentPath()]);
    }

    private function owner(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }

    private function records(): HasMany
    {
        $user = $this->owner();

        return match ($this->resource) {
            'classes' => $user->academicClasses(),
            'semesters' => $user->courseSemesters(),
            'batches' => $user->academicBatches(),
            'sections' => $user->academicSections(),
        };
    }

    private function parentRecords(string $field): HasMany
    {
        $user = $this->owner();

        return match ($field) {
            'course_id' => $user->courses(),
            'academic_class_id' => $user->academicClasses(),
            'academic_session_id' => $user->academicSessions(),
            'academic_batch_id' => $user->academicBatches(),
        };
    }

    private function parentLabel(?Model $parent): string
    {
        return match (true) {
            $parent === null => 'No longer available',
            $parent instanceof Course => $parent->course_name.' ('.$parent->course_code.')',
            $parent instanceof AcademicSession => $parent->start_year.' - '.$parent->end_year,
            $parent instanceof AcademicClass => $parent->getAttribute('name').' / '.$this->parentLabel($parent->getRelation('course')),
            $parent instanceof AcademicBatch => $parent->getAttribute('name').' / '.$this->parentLabel($parent->getRelation('academicClass')).' / '.$this->parentLabel($parent->getRelation('academicSession')),
        };
    }

    private function duplicateExists(array $matches): bool
    {
        return $this->records()->where($matches)->when($this->editingId !== null, fn ($query) => $query->whereKeyNot($this->editingId))->exists();
    }

    private function cacheKey(): string
    {
        return 'users:'.$this->owner()->id.':class-management:'.$this->resource.':first-page';
    }
}
