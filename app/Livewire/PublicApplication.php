<?php

namespace App\Livewire;

use App\Livewire\Concerns\HandlesApplicationForm;
use App\Models\Organisation;
use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

class PublicApplication extends Component
{
    use HandlesApplicationForm, WithFileUploads;

    #[Locked]
    public string $slug = '';

    #[Locked]
    public ?string $submittedNumber = null;

    public string $website = '';

    public bool $declaration = false;

    public function mount(string $slug): void
    {
        $this->slug = $slug;
        $this->organisation();
    }

    public function save(): void
    {
        $organisation = $this->organisation();
        abort_if($this->submittedNumber !== null, 409);
        $key = 'public-application:'.$this->slug.':'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['declaration' => 'Too many applications were submitted from this network. Please try again in '.ceil(RateLimiter::availableIn($key) / 60).' minutes.']);
        }
        $owner = User::findOrFail($organisation->user_id);
        $data = $this->validateApplication($owner, null);
        if (! $this->declaration) {
            throw ValidationException::withMessages(['declaration' => 'Please confirm that the information is correct.']);
        }
        RateLimiter::hit($key, 3600);
        if ($this->website !== '') {
            // Honeypot filled: pretend success without storing anything.
            $this->resetApplicationForm();
            $this->submittedNumber = 'RECEIVED';

            return;
        }
        $application = $this->persistApplication($owner, null, $data, 'online', true);
        $this->resetApplicationForm();
        $this->submittedNumber = $application->application_no;
    }

    protected function organisation(): Organisation
    {
        $organisation = Organisation::query()->where('application_slug', $this->slug)->first();
        abort_unless($organisation && $organisation->accepting_applications, 404);

        return $organisation;
    }

    public function render()
    {
        $organisation = $this->organisation();
        $owner = User::findOrFail($organisation->user_id);

        return view('livewire.admissions.public-application', [
            'organisation' => $organisation,
            'sessions' => $owner->academicSessions()->orderByDesc('start_year')->get(['id', 'start_year', 'end_year'])
                ->mapWithKeys(fn ($session) => [$session->id => $session->start_year.'-'.$session->end_year])->all(),
            'courses' => $owner->courses()->where('status', true)->orderBy('course_name')->get(['id', 'course_name', 'course_code'])
                ->mapWithKeys(fn ($course) => [$course->id => $course->course_name.' ('.$course->course_code.')'])->all(),
            'classes' => $this->classOptions($owner),
        ]);
    }
}
