<?php

namespace App\Livewire;

use App\Models\AcademicSession;
use App\Models\CourseSemester;
use App\Models\CurriculumLesson;
use App\Models\CurriculumUnit;
use App\Models\LearningMaterial;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class AcademicContent extends Component
{
    use WithFileUploads, WithPagination;

    private const DEFINITIONS = [
        'calendar' => [
            'title' => 'Academic Calendar',
            'label' => 'calendar event',
            'relation' => 'academicCalendarEvents',
            'fields' => ['title', 'starts_on', 'ends_on', 'academic_session_id', 'details'],
            'search' => ['title'],
            'parents' => ['academic_session_id'],
            'columns' => ['title', 'starts_on', 'ends_on', 'academic_session_id'],
        ],
        'holidays' => [
            'title' => 'Holiday Management',
            'label' => 'holiday',
            'relation' => 'academicCalendarEvents',
            'fields' => ['title', 'starts_on', 'ends_on', 'academic_session_id', 'details'],
            'search' => ['title'],
            'parents' => ['academic_session_id'],
            'columns' => ['title', 'starts_on', 'ends_on', 'academic_session_id'],
        ],
        'accreditations' => [
            'title' => 'Accreditation Information',
            'label' => 'accreditation record',
            'relation' => 'accreditations',
            'fields' => ['agency', 'reference', 'title', 'awarded_on', 'expires_on', 'details'],
            'search' => ['agency', 'title', 'reference'],
            'parents' => [],
            'columns' => ['agency', 'title', 'reference', 'expires_on'],
        ],
        'subjects' => [
            'title' => 'Subject Catalog',
            'label' => 'subject',
            'relation' => 'subjects',
            'fields' => ['subject_code', 'name', 'description', 'status'],
            'search' => ['subject_code', 'name'],
            'parents' => [],
            'columns' => ['subject_code', 'name', 'status'],
        ],
        'subject-mapping' => [
            'title' => 'Subject Mapping',
            'label' => 'subject mapping',
            'relation' => 'courseSubjects',
            'fields' => ['course_semester_id', 'subject_id', 'credits'],
            'search' => [],
            'parents' => ['course_semester_id', 'subject_id'],
            'columns' => ['subject_id', 'course_semester_id', 'credits'],
        ],
        'syllabi' => [
            'title' => 'Syllabus Management',
            'label' => 'syllabus',
            'relation' => 'syllabi',
            'fields' => ['course_semester_id', 'title', 'content'],
            'search' => ['title'],
            'parents' => ['course_semester_id'],
            'columns' => ['title', 'course_semester_id'],
        ],
        'outcomes' => [
            'title' => 'Course Outcomes',
            'label' => 'course outcome',
            'relation' => 'courseOutcomes',
            'fields' => ['course_semester_id', 'code', 'title', 'description'],
            'search' => ['code', 'title'],
            'parents' => ['course_semester_id'],
            'columns' => ['code', 'title', 'course_semester_id'],
        ],
        'units' => [
            'title' => 'Unit Planning',
            'label' => 'unit',
            'relation' => 'curriculumUnits',
            'fields' => ['course_semester_id', 'title', 'content', 'position'],
            'search' => ['title'],
            'parents' => ['course_semester_id'],
            'columns' => ['position', 'title', 'course_semester_id'],
        ],
        'lessons' => [
            'title' => 'Lesson Planning',
            'label' => 'lesson',
            'relation' => 'curriculumLessons',
            'fields' => ['curriculum_unit_id', 'title', 'content', 'position'],
            'search' => ['title'],
            'parents' => ['curriculum_unit_id'],
            'columns' => ['position', 'title', 'curriculum_unit_id'],
        ],
        'materials' => [
            'title' => 'Learning Materials',
            'label' => 'learning material',
            'relation' => 'learningMaterials',
            'fields' => ['curriculum_lesson_id', 'title', 'material_type', 'url'],
            'search' => ['title'],
            'parents' => ['curriculum_lesson_id'],
            'columns' => ['title', 'material_type', 'curriculum_lesson_id'],
        ],
    ];

    #[Locked]
    public string $resource;

    #[Locked]
    public ?int $editingId = null;

    #[Locked]
    public string $calendarDate = '';

    #[Locked]
    public bool $calendarFormOpen = false;

    public array $form = [
        'title' => '', 'starts_on' => '', 'ends_on' => '', 'academic_session_id' => '', 'details' => '',
        'starts_time' => '', 'ends_time' => '', 'all_day' => true, 'category' => 'event',
        'agency' => '', 'reference' => '', 'awarded_on' => '', 'expires_on' => '',
        'subject_code' => '', 'name' => '', 'description' => '', 'status' => true,
        'course_semester_id' => '', 'subject_id' => '', 'credits' => '',
        'code' => '', 'content' => '', 'position' => '1', 'curriculum_unit_id' => '',
        'curriculum_lesson_id' => '', 'material_type' => 'external', 'url' => '',
    ];

    public $upload = null;

    public string $search = '';

    public string $notice = '';

    public string $actionError = '';

    public static function pageTitle(string $resource): string
    {
        abort_unless(isset(self::DEFINITIONS[$resource]), 404);

        return self::DEFINITIONS[$resource]['title'];
    }

    public function mount(string $resource): void
    {
        abort_unless(isset(self::DEFINITIONS[$resource]), 404);
        $this->resource = $resource;
        if ($this->hasScheduler()) {
            $this->calendarDate = today()->toDateString();
        }
        if ($resource === 'holidays') {
            $this->form['category'] = 'holiday';
        }
    }

    private function hasScheduler(): bool
    {
        return \in_array($this->resource, ['calendar', 'holidays'], true);
    }

    public function boot(): void
    {
        abort_unless($this->owner()->cachedOrganisation() !== null, 403);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function selectCalendarDate(string $date): void
    {
        abort_unless($this->hasScheduler(), 404);

        $this->resetValidation('calendarDate');
        $this->calendarDate = Validator::make(['calendarDate' => $date], [
            'calendarDate' => ['required', 'date_format:Y-m-d'],
        ], [], ['calendarDate' => 'calendar date'])->validate()['calendarDate'];
    }

    public function calendarEvents(string $date, string $view = 'week'): array
    {
        abort_unless($this->hasScheduler(), 404);
        Validator::make(['date' => $date, 'view' => $view], [
            'date' => ['required', 'date_format:Y-m-d'],
            'view' => ['required', 'in:day,week,weekdays'],
        ])->validate();
        $first = Date::parse($date);
        $last = $first;
        if ($view !== 'day') {
            $first = $first->startOfWeek(0);
            $last = $first->addDays(6);
        }

        return $this->records()
            ->whereDate('starts_on', '<=', $last->toDateString())
            ->whereDate('ends_on', '>=', $first->toDateString())
            ->orderBy('starts_on')->orderBy('id')->get()
            ->map(fn (Model $event) => [
                'id' => $event->getKey(), 'title' => $event->getAttribute('title'),
                'category' => $event->getAttribute('category'),
                'starts_on' => $event->getAttribute('starts_on')->toDateString(),
                'ends_on' => $event->getAttribute('ends_on')->toDateString(),
                'starts_time' => $event->getAttribute('starts_time') === null ? null : substr($event->getAttribute('starts_time'), 0, 5),
                'ends_time' => $event->getAttribute('ends_time') === null ? null : substr($event->getAttribute('ends_time'), 0, 5),
            ])->all();
    }

    public function createCalendarEvent(string $date, string $start = '', string $end = ''): void
    {
        $this->selectCalendarDate($date);
        Validator::make(['start' => $start, 'end' => $end], [
            'start' => ['nullable', 'date_format:H:i'],
            'end' => ['nullable', 'regex:/^(?:[01]\d|2[0-3]):[0-5]\d$|^24:00$/'],
        ])->validate();
        $this->cancelEdit();
        if ($this->resource === 'holidays') {
            $start = $end = '';
        }
        $this->form['starts_on'] = $date;
        $this->form['ends_on'] = $end === '24:00' ? Date::parse($date)->addDay()->toDateString() : $date;
        $this->form['starts_time'] = $start;
        $this->form['ends_time'] = $end === '24:00' ? '00:00' : $end;
        $this->form['all_day'] = $start === '';
        $this->calendarFormOpen = true;
    }

    public function moveCalendarEvent(int $id, string $source, string $target, ?string $start = null, ?string $end = null): void
    {
        abort_unless($this->hasScheduler(), 404);
        $this->resetValidation(['calendarDate', 'source', 'target', 'start', 'end']);
        Validator::make(compact('source', 'target', 'start', 'end'), [
            'source' => ['required', 'date_format:Y-m-d'],
            'target' => ['required', 'date_format:Y-m-d'],
            'start' => ['nullable', 'date_format:H:i', 'required_with:end'],
            'end' => ['nullable', 'regex:/^(?:[01]\d|2[0-3]):[0-5]\d$|^24:00$/', 'required_with:start'],
        ])->validate();
        if ($start !== null && $end !== null && $end <= $start) {
            throw ValidationException::withMessages(['end' => 'The end time must be later than the start time.']);
        }
        DB::transaction(function () use ($id, $source, $target, $start, $end) {
            $record = $this->records()->lockForUpdate()->findOrFail($id);
            $first = $record->getAttribute('starts_on');
            $last = $record->getAttribute('ends_on');
            if ($source < $first->toDateString() || $source > $last->toDateString()) {
                throw ValidationException::withMessages(['calendarDate' => 'This event has changed. Reload the calendar before moving it.']);
            }
            $days = (int) Date::parse($source)->diffInDays(Date::parse($target), false);
            $data = ['starts_on' => $first->addDays($days)->toDateString(), 'ends_on' => $last->addDays($days)->toDateString()];
            if ($first->isSameDay($last) && $record->getAttribute('starts_time') !== null && $start !== null) {
                $data += ['starts_time' => $start, 'ends_time' => $end === '24:00' ? '00:00' : $end];
                if ($end === '24:00') {
                    $data['ends_on'] = Date::parse($data['ends_on'])->addDay()->toDateString();
                }
            }
            $record->update($data);
        });
        Cache::forget($this->cacheKey());
        $this->dispatch('academic-calendar-refresh');
    }

    public function updatedFormMaterialType(): void
    {
        $this->resetValidation(['form.url', 'upload']);
    }

    public function cancelEdit(): void
    {
        $this->calendarFormOpen = false;
        $this->reset('form', 'upload', 'editingId', 'notice', 'actionError');
        $this->form['status'] = true;
        $this->form['position'] = '1';
        $this->form['material_type'] = 'external';
        if ($this->resource === 'holidays') {
            $this->form['category'] = 'holiday';
        }
        $this->resetValidation();
    }

    public function edit(int $id): void
    {
        $record = $this->records()->findOrFail($id);
        $this->cancelEdit();
        $this->editingId = $record->getKey();
        foreach (self::DEFINITIONS[$this->resource]['fields'] as $field) {
            $value = $record->getAttribute($field);
            $this->form[$field] = $value instanceof \DateTimeInterface ? $value->format('Y-m-d') : ($value ?? '');
        }
        if ($this->hasScheduler()) {
            $this->form['category'] = $record->getAttribute('category');
            $this->form['all_day'] = $record->getAttribute('starts_time') === null;
            $this->form['starts_time'] = substr($record->getAttribute('starts_time') ?? '', 0, 5);
            $this->form['ends_time'] = substr($record->getAttribute('ends_time') ?? '', 0, 5);
            $this->calendarFormOpen = true;
        }
    }

    public function editingHasFile(): bool
    {
        return $this->editingId !== null
            && $this->records()->whereKey($this->editingId)->value('file_path') !== null;
    }

    public function save(): void
    {
        $this->reset('notice', 'actionError');
        $definition = self::DEFINITIONS[$this->resource];
        foreach (['title', 'agency', 'reference', 'subject_code', 'name', 'code', 'url'] as $field) {
            if (isset($this->form[$field]) && \is_string($this->form[$field])) {
                $this->form[$field] = trim($this->form[$field]);
            }
        }
        if ($this->resource === 'subjects') {
            $this->form['subject_code'] = mb_strtoupper($this->form['subject_code']);
        }

        $rules = $this->rules();
        $data = $this->validate($rules, [], $this->attributes())['form'];
        if (\array_key_exists('academic_session_id', $data) && $data['academic_session_id'] === '') {
            $data['academic_session_id'] = null;
        }
        if ($this->resource === 'calendar') {
            if ($data['all_day']) {
                $data['starts_time'] = null;
                $data['ends_time'] = null;
            } elseif ($data['starts_on'] === $data['ends_on'] && $data['ends_time'] <= $data['starts_time']) {
                throw ValidationException::withMessages(['form.ends_time' => 'The end time must be later than the start time.']);
            }
            unset($data['all_day']);
        } elseif ($this->resource === 'holidays') {
            $data['starts_time'] = null;
            $data['ends_time'] = null;
        }
        $this->verifyParents($data, $definition['parents']);
        $this->verifyUnique($data);

        $record = $this->editingId === null ? null : $this->records()->findOrFail($this->editingId);
        $previousFile = $record instanceof LearningMaterial ? $record->file_path : null;
        $newFile = null;

        try {
            DB::transaction(function () use ($data, $record, &$newFile) {
                if ($this->upload !== null) {
                    $storedPath = $this->upload->store('learning-materials/'.$this->owner()->getKey(), 'local');
                    if (! \is_string($storedPath)) {
                        throw new \RuntimeException('The learning material could not be stored.');
                    }
                    $newFile = $storedPath;
                    $data['file_path'] = $newFile;
                } elseif ($this->resource === 'materials' && $data['material_type'] === 'external') {
                    $data['file_path'] = null;
                }

                if ($this->resource === 'calendar' || $this->resource === 'holidays') {
                    $data['category'] = $this->resource === 'holidays' ? 'holiday' : $data['category'];
                }
                if ($this->resource === 'materials' && $data['material_type'] === 'file') {
                    $data['url'] = null;
                }
                if ($this->resource === 'materials' && $data['material_type'] === 'external') {
                    $data['file_path'] = null;
                }

                if ($record === null) {
                    $this->records()->create($data);
                } else {
                    $record->update($data);
                }
            });
        } catch (UniqueConstraintViolationException $exception) {
            if ($newFile !== null) {
                Storage::disk('local')->delete($newFile);
            }
            $this->addError('form.'.$this->uniqueField(), 'A matching record already exists for these selections.');

            return;
        } catch (\Throwable $exception) {
            if ($newFile !== null) {
                Storage::disk('local')->delete($newFile);
            }
            throw $exception;
        }

        if ($newFile !== null && $previousFile !== null) {
            Storage::disk('local')->delete($previousFile);
        } elseif ($this->resource === 'materials' && $record instanceof LearningMaterial
            && $data['material_type'] === 'external' && $previousFile !== null) {
            Storage::disk('local')->delete($previousFile);
        }

        $message = ucfirst($definition['label']).($this->editingId === null ? ' added.' : ' updated.');
        $this->cancelEdit();
        $this->notice = $message;
        Cache::forget($this->cacheKey());
        $this->resetPage();
        if ($this->resource === 'calendar' || $this->resource === 'holidays') {
            $this->dispatch('academic-calendar-refresh');
        }
    }

    public function delete(int $id): void
    {
        $this->reset('notice', 'actionError');
        $record = $this->records()->findOrFail($id);
        $blocked = match (true) {
            $record instanceof Subject && $record->courseSubjects()->exists() => 'Remove its course mappings before deleting this subject.',
            $record instanceof CourseSemester && $this->owner()->syllabi()->where('course_semester_id', $id)->exists() => 'Remove its syllabus before deleting this semester.',
            $record instanceof CourseSemester && $this->owner()->courseOutcomes()->where('course_semester_id', $id)->exists() => 'Remove its outcomes before deleting this semester.',
            $record instanceof CourseSemester && $this->owner()->curriculumUnits()->where('course_semester_id', $id)->exists() => 'Remove its units before deleting this semester.',
            $record instanceof CurriculumUnit && $record->lessons()->exists() => 'Remove its lessons before deleting this unit.',
            $record instanceof CurriculumLesson && $record->learningMaterials()->exists() => 'Remove its learning materials before deleting this lesson.',
            default => null,
        };
        if ($blocked !== null) {
            $this->actionError = $blocked;

            return;
        }
        $file = $record instanceof LearningMaterial ? $record->file_path : null;
        $record->delete();
        if ($file !== null) {
            Storage::disk('local')->delete($file);
        }
        if ($this->editingId === $id) {
            $this->cancelEdit();
        }
        $this->notice = ucfirst(self::DEFINITIONS[$this->resource]['label']).' deleted.';
        Cache::forget($this->cacheKey());
        $this->resetPage();
        if ($this->resource === 'calendar' || $this->resource === 'holidays') {
            $this->dispatch('academic-calendar-refresh');
        }
    }

    public function render(): View
    {
        $definition = self::DEFINITIONS[$this->resource];
        $parents = $this->parentOptions($definition['parents']);

        return view('livewire.academic-content', [
            'definition' => $definition,
            'parents' => $parents,
            'records' => $this->page($definition),
            'calendarAgenda' => $this->resource === 'calendar'
                ? $this->owner()->academicCalendarEvents()
                    ->whereIn('category', ['event', 'holiday'])
                    ->whereDate('starts_on', '<=', $this->calendarDate)
                    ->whereDate('ends_on', '>=', $this->calendarDate)
                    ->orderBy('starts_on')->orderBy('title')->orderBy('id')
                    ->get(['id', 'category', 'title', 'starts_on', 'ends_on'])
                : null,
        ]);
    }

    private function rules(): array
    {
        $rules = ['form.title' => ['required', 'string', 'max:255']];
        foreach (self::DEFINITIONS[$this->resource]['parents'] as $field) {
            $optionalSession = $field === 'academic_session_id' && \in_array($this->resource, ['calendar', 'holidays'], true);
            $rules['form.'.$field] = [$optionalSession ? 'nullable' : 'required', 'integer', 'min:1'];
        }
        switch ($this->resource) {
            case 'calendar':
            case 'holidays':
                $rules += [
                    'form.starts_on' => ['required', 'date'],
                    'form.ends_on' => ['required', 'date', 'after_or_equal:form.starts_on'],
                    'form.academic_session_id' => ['nullable', 'integer', 'min:1'],
                    'form.details' => ['nullable', 'string', 'max:10000'],
                ];
                if ($this->resource === 'calendar') {
                    $rules += [
                        'form.category' => ['required', 'in:event,holiday'],
                        'form.all_day' => ['required', 'boolean'],
                        'form.starts_time' => ['exclude_if:form.all_day,true', 'required', 'date_format:H:i'],
                        'form.ends_time' => ['exclude_if:form.all_day,true', 'required', 'date_format:H:i'],
                    ];
                }
                break;
            case 'accreditations':
                $rules = [
                    'form.agency' => ['required', 'string', 'max:120'],
                    'form.reference' => ['nullable', 'string', 'max:120'],
                    'form.title' => ['required', 'string', 'max:255'],
                    'form.awarded_on' => ['nullable', 'date'],
                    'form.expires_on' => array_merge(
                        ['nullable', 'date'],
                        $this->form['awarded_on'] !== '' ? ['after_or_equal:form.awarded_on'] : [],
                    ),
                    'form.details' => ['nullable', 'string', 'max:10000'],
                ];
                break;
            case 'subjects':
                $rules = [
                    'form.subject_code' => ['required', 'string', 'max:50'],
                    'form.name' => ['required', 'string', 'max:255'],
                    'form.description' => ['nullable', 'string', 'max:10000'],
                    'form.status' => ['required', 'boolean'],
                ];
                break;
            case 'subject-mapping':
                $rules = [
                    'form.course_semester_id' => ['required', 'integer', 'min:1'],
                    'form.subject_id' => ['required', 'integer', 'min:1'],
                    'form.credits' => ['nullable', 'integer', 'min:0', 'max:1000'],
                ];
                break;
            case 'syllabi':
                $rules = [
                    'form.course_semester_id' => ['required', 'integer', 'min:1'],
                    'form.title' => ['required', 'string', 'max:255'],
                    'form.content' => ['nullable', 'string', 'max:50000'],
                ];
                break;
            case 'outcomes':
                $rules = [
                    'form.course_semester_id' => ['required', 'integer', 'min:1'],
                    'form.code' => ['required', 'string', 'max:50'],
                    'form.title' => ['required', 'string', 'max:255'],
                    'form.description' => ['required', 'string', 'max:10000'],
                ];
                break;
            case 'units':
                $rules = [
                    'form.course_semester_id' => ['required', 'integer', 'min:1'],
                    'form.title' => ['required', 'string', 'max:255'],
                    'form.content' => ['nullable', 'string', 'max:50000'],
                    'form.position' => ['required', 'integer', 'min:1', 'max:2147483647'],
                ];
                break;
            case 'lessons':
                $rules = [
                    'form.curriculum_unit_id' => ['required', 'integer', 'min:1'],
                    'form.title' => ['required', 'string', 'max:255'],
                    'form.content' => ['nullable', 'string', 'max:50000'],
                    'form.position' => ['required', 'integer', 'min:1', 'max:2147483647'],
                ];
                break;
            case 'materials':
                $rules = [
                    'form.curriculum_lesson_id' => ['required', 'integer', 'min:1'],
                    'form.title' => ['required', 'string', 'max:255'],
                    'form.material_type' => ['required', 'in:file,external'],
                    'form.url' => ['nullable', 'required_if:form.material_type,external', 'url:http,https', 'max:2048'],
                    'upload' => [$this->form['material_type'] === 'file' && ! $this->editingHasFile() ? 'required' : 'nullable', 'file', 'max:10240'],
                ];
                break;
        }

        return $rules;
    }

    private function attributes(): array
    {
        return [
            'form.starts_on' => 'start date',
            'form.ends_on' => 'end date',
            'form.starts_time' => 'start time',
            'form.ends_time' => 'end time',
            'form.academic_session_id' => 'academic session',
            'form.course_semester_id' => 'course semester',
            'form.subject_id' => 'subject',
            'form.curriculum_unit_id' => 'unit',
            'form.curriculum_lesson_id' => 'lesson',
            'form.subject_code' => 'subject code',
            'form.material_type' => 'material type',
            'upload' => 'file',
        ];
    }

    private function verifyParents(array $data, array $parents): void
    {
        foreach ($parents as $field) {
            if (($data[$field] ?? null) === null || $data[$field] === '') {
                continue;
            }
            $exists = match ($field) {
                'academic_session_id' => $this->owner()->academicSessions()->whereKey($data[$field])->exists(),
                'course_semester_id' => $this->owner()->courseSemesters()->whereKey($data[$field])->exists(),
                'subject_id' => $this->owner()->subjects()->whereKey($data[$field])->exists(),
                'curriculum_unit_id' => $this->owner()->curriculumUnits()->whereKey($data[$field])->exists(),
                'curriculum_lesson_id' => $this->owner()->curriculumLessons()->whereKey($data[$field])->exists(),
                default => false,
            };
            if (! $exists) {
                throw ValidationException::withMessages([
                    'form.'.$field => 'Select an available '.str_replace('_', ' ', $field).'.',
                ]);
            }
        }
    }

    private function verifyUnique(array $data): void
    {
        $query = $this->records();
        if ($this->editingId !== null) {
            $query->where('id', '<>', $this->editingId);
        }
        $field = $this->uniqueField();
        $duplicate = match ($this->resource) {
            'subjects' => $query->where('subject_code', $data['subject_code'])->exists(),
            'subject-mapping' => $query->where('course_semester_id', $data['course_semester_id'])->where('subject_id', $data['subject_id'])->exists(),
            'syllabi' => $query->where('course_semester_id', $data['course_semester_id'])->exists(),
            'outcomes' => $query->where('course_semester_id', $data['course_semester_id'])->where('code', $data['code'])->exists(),
            'units' => $query->where('course_semester_id', $data['course_semester_id'])->where('position', $data['position'])->exists(),
            'lessons' => $query->where('curriculum_unit_id', $data['curriculum_unit_id'])->where('position', $data['position'])->exists(),
            default => false,
        };
        if ($duplicate) {
            throw ValidationException::withMessages(['form.'.$field => 'A matching record already exists for these selections.']);
        }
    }

    private function uniqueField(): string
    {
        return match ($this->resource) {
            'subjects' => 'subject_code',
            'subject-mapping' => 'subject_id',
            'syllabi' => 'course_semester_id',
            'outcomes' => 'code',
            'units', 'lessons' => 'position',
            default => 'title',
        };
    }

    private function parentOptions(array $parents): array
    {
        $options = [];
        foreach ($parents as $field) {
            $options[$field] = match ($field) {
                'academic_session_id' => $this->owner()->academicSessions()->orderBy('start_year')->get()
                    ->mapWithKeys(fn (AcademicSession $session) => [$session->getKey() => $session->start_year.' - '.$session->end_year])->all(),
                'course_semester_id' => $this->owner()->courseSemesters()->with('course')->orderBy('course_id')->orderBy('number')->get()
                    ->mapWithKeys(fn (CourseSemester $semester) => [$semester->getKey() => ($semester->course?->course_name ?? 'Course').' - Semester '.$semester->number])->all(),
                'subject_id' => $this->owner()->subjects()->where('status', true)->orderBy('name')->get()
                    ->mapWithKeys(fn (Subject $subject) => [$subject->getKey() => $subject->subject_code.' - '.$subject->name])->all(),
                'curriculum_unit_id' => $this->owner()->curriculumUnits()->with('courseSemester.course')->orderBy('course_semester_id')->orderBy('position')->get()
                    ->mapWithKeys(fn (CurriculumUnit $unit) => [$unit->getKey() => $unit->title.' ('.($unit->courseSemester?->course?->course_name ?? 'Course').' / Semester '.$unit->courseSemester?->number.')'])->all(),
                'curriculum_lesson_id' => $this->owner()->curriculumLessons()->with('curriculumUnit.courseSemester.course')->orderBy('curriculum_unit_id')->orderBy('position')->get()
                    ->mapWithKeys(fn (CurriculumLesson $lesson) => [$lesson->getKey() => $lesson->title.' ('.$lesson->curriculumUnit?->title.')'])->all(),
                default => [],
            };
        }

        return $options;
    }

    private function records(): HasMany
    {
        $relation = self::DEFINITIONS[$this->resource]['relation'];
        $records = $this->owner()->{$relation}();
        if ($this->resource === 'calendar') {
            $records->whereIn('category', ['event', 'holiday']);
        } elseif ($this->resource === 'holidays') {
            $records->where('category', 'holiday');
        }

        return $records;
    }

    private function page(array $definition): LengthAwarePaginator
    {
        $query = $this->records()->orderBy('id', 'desc');
        $with = match ($this->resource) {
            'calendar', 'holidays' => ['academicSession'],
            'subject-mapping' => ['subject', 'courseSemester.course'],
            'syllabi', 'outcomes', 'units' => ['courseSemester.course'],
            'lessons' => ['curriculumUnit.courseSemester.course'],
            'materials' => ['lesson.curriculumUnit'],
            default => [],
        };
        if ($this->search !== '' && $definition['search'] !== []) {
            $query->where(function ($builder) use ($definition) {
                foreach ($definition['search'] as $index => $column) {
                    $method = $index === 0 ? 'whereLike' : 'orWhereLike';
                    $builder->{$method}($column, '%'.trim($this->search).'%');
                }
            });
        }
        if ($this->search !== '' || Paginator::resolveCurrentPage() !== 1) {
            return $query->with($with)->paginate(10);
        }

        $cached = Cache::remember($this->cacheKey(), 300, function () use ($query) {
            $page = $query->paginate(10);

            return ['items' => $page->getCollection()->map(fn (Model $item) => $item->getAttributes())->all(), 'total' => $page->total()];
        });
        $items = $query->getModel()->newQuery()->hydrate($cached['items'])->load($with);

        return new LengthAwarePaginator($items, $cached['total'], 10, 1, ['path' => Paginator::resolveCurrentPath()]);
    }

    private function cacheKey(): string
    {
        return 'users:'.$this->owner()->getKey().':academic-content:'.$this->resource.':page:1';
    }

    private function owner(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
