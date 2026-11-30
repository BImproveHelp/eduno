<?php

namespace App\Livewire;

use App\Livewire\Concerns\InteractsWithAdmissions;
use App\Models\Student;
use App\Models\StudentIdHistory;
use App\Models\StudentIdSetting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

class StudentIdGeneration extends Component
{
    use InteractsWithAdmissions, WithPagination;

    public const SEPARATORS = ['-' => 'Hyphen (-)', '/' => 'Slash (/)', '_' => 'Underscore (_)'];

    public array $settings = [];

    public string $sessionFilter = '';

    public string $courseFilter = '';

    public string $classFilter = '';

    public string $search = '';

    public bool $withoutCode = true;

    public array $selected = [];

    public string $notice = '';

    public string $actionError = '';

    public function mount(): void
    {
        $setting = $this->setting($this->owner());
        $this->settings = [
            'prefix' => $setting->prefix,
            'include_year' => $setting->include_year,
            'include_course_code' => $setting->include_course_code,
            'separator' => $setting->separator,
            'padding' => (string) $setting->padding,
            'card_valid_months' => (string) ($setting->card_valid_months ?? ''),
        ];
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['sessionFilter', 'courseFilter', 'classFilter', 'search', 'withoutCode'], true)) {
            $this->reset('selected');
            $this->resetPage();
        }
        if ($property === 'courseFilter') {
            $this->classFilter = '';
        }
    }

    public function saveSettings(): void
    {
        $this->settings['prefix'] = strtoupper(trim((string) $this->settings['prefix']));
        $data = $this->validate([
            'settings.prefix' => ['required', 'string', 'max:10', 'regex:/^[A-Z0-9]+$/'],
            'settings.include_year' => ['boolean'],
            'settings.include_course_code' => ['boolean'],
            'settings.separator' => ['required', Rule::in(array_keys(self::SEPARATORS))],
            'settings.padding' => ['required', 'integer', 'between:3,8'],
            'settings.card_valid_months' => ['nullable', 'integer', 'between:1,120'],
        ], ['settings.prefix.regex' => 'Use letters and numbers only.'], [
            'settings.prefix' => 'prefix', 'settings.separator' => 'separator', 'settings.padding' => 'number length',
            'settings.card_valid_months' => 'card validity',
        ])['settings'];
        $data['card_valid_months'] = $data['card_valid_months'] === '' || $data['card_valid_months'] === null ? null : (int) $data['card_valid_months'];
        $this->setting($this->owner())->update($data);
        $this->reset('actionError');
        $this->notice = 'ID format saved. It applies to IDs generated from now on.';
    }

    public function generate(int $id): void
    {
        $this->generateFor([$id], false);
    }

    public function regenerate(int $id): void
    {
        $this->generateFor([$id], true);
    }

    public function generateSelected(): void
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $this->selected))));
        if ($ids === []) {
            $this->actionError = 'Select at least one student.';
            $this->notice = '';

            return;
        }
        $this->generateFor(array_slice($ids, 0, 200), false);
        $this->reset('selected');
    }

    /** Codes are issued under a lock on the settings row and are never reused, even after regeneration. */
    protected function generateFor(array $ids, bool $replace): void
    {
        $owner = $this->owner();
        $this->setting($owner);
        $this->reset('notice', 'actionError');
        [$generated, $skipped] = DB::transaction(function () use ($owner, $ids, $replace) {
            $setting = $owner->studentIdSetting()->lockForUpdate()->firstOrFail();
            $students = $owner->students()->with(['course:id,course_code', 'academicSession:id,start_year'])
                ->whereKey($ids)->lockForUpdate()->orderBy('id')->get();
            $number = $setting->next_number;
            $generated = 0;
            $skipped = count($ids) - $students->count();
            foreach ($students as $student) {
                if ($student->student_code !== null && ! $replace) {
                    $skipped++;

                    continue;
                }
                do {
                    $code = $setting->format($number++, $student->course?->course_code, (int) ($student->academicSession?->start_year ?? now()->year));
                } while ($this->codeTaken($owner, $code));
                $old = $student->student_code;
                $student->forceFill(['student_code' => $code])->save();
                $student->idHistories()->create(['user_id' => $owner->id, 'old_code' => $old, 'new_code' => $code, 'generated_by' => $owner->id]);
                $generated++;
            }
            $setting->forceFill(['next_number' => $number])->save();

            return [$generated, $skipped];
        });
        $this->notice = $generated === 0 ? 'No IDs were generated.' : $generated.' student ID'.($generated === 1 ? '' : 's').' generated.';
        if ($skipped > 0) {
            $this->notice .= ' '.$skipped.' skipped because they already have an ID.';
        }
    }

    protected function codeTaken(User $owner, string $code): bool
    {
        return $owner->students()->withTrashed()->where('student_code', $code)->exists()
            || StudentIdHistory::query()->where('user_id', $owner->id)->where('new_code', $code)->exists();
    }

    protected function setting(User $owner): StudentIdSetting
    {
        return $owner->studentIdSetting()->firstOrCreate([], StudentIdSetting::DEFAULTS);
    }

    protected function studentQuery(User $owner)
    {
        $search = trim($this->search);

        return $owner->students()
            ->when(ctype_digit($this->sessionFilter), fn ($query) => $query->where('academic_session_id', (int) $this->sessionFilter))
            ->when(ctype_digit($this->courseFilter), fn ($query) => $query->where('course_id', (int) $this->courseFilter))
            ->when(ctype_digit($this->classFilter), fn ($query) => $query->where('academic_class_id', (int) $this->classFilter))
            ->when($this->withoutCode, fn ($query) => $query->whereNull('student_code'))
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query->whereLike('admission_no', '%'.$search.'%')
                ->orWhereLike('student_code', '%'.$search.'%')->orWhereLike('first_name', '%'.$search.'%')->orWhereLike('last_name', '%'.$search.'%')));
    }

    public function render()
    {
        $owner = $this->owner();
        $setting = $this->setting($owner);
        $preview = new StudentIdSetting([
            'prefix' => strtoupper((string) $this->settings['prefix']) ?: 'STU',
            'include_year' => (bool) $this->settings['include_year'],
            'include_course_code' => (bool) $this->settings['include_course_code'],
            'separator' => array_key_exists($this->settings['separator'], self::SEPARATORS) ? $this->settings['separator'] : '-',
            'padding' => min(8, max(3, (int) $this->settings['padding'])),
        ]);

        return view('livewire.admissions.student-ids', [
            'preview' => $preview->format($setting->next_number, 'BCA', now()->year),
            'nextNumber' => $setting->next_number,
            'students' => $this->studentQuery($owner)
                ->with(['course:id,course_name', 'academicClass:id,name', 'academicSession:id,start_year,end_year'])
                ->orderBy('admission_no')->paginate(15),
            'sessions' => $this->sessionOptions($owner),
            'courses' => $this->courseOptions($owner),
            'classes' => ctype_digit($this->courseFilter) ? $owner->academicClasses()->where('course_id', (int) $this->courseFilter)->orderBy('name')->pluck('name', 'id')->all() : [],
            'histories' => StudentIdHistory::query()->where('user_id', $owner->id)->with('student:id,first_name,last_name,admission_no')->latest('id')->limit(10)->get(),
        ]);
    }
}
