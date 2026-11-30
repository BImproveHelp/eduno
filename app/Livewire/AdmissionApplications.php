<?php

namespace App\Livewire;

use App\Livewire\Concerns\HandlesApplicationForm;
use App\Livewire\Concerns\InteractsWithAdmissions;
use App\Models\AdmissionApplication;
use App\Models\Organisation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use RuntimeException;

class AdmissionApplications extends Component
{
    use HandlesApplicationForm, InteractsWithAdmissions, WithFileUploads, WithPagination;

    #[Locked]
    public ?int $editingId = null;

    #[Locked]
    public ?int $enquiryId = null;

    public string $tab = 'list';

    public bool $showBin = false;

    public string $search = '';

    public string $statusFilter = '';

    public string $notice = '';

    public string $actionError = '';

    public function mount(?int $enquiry = null): void
    {
        if ($enquiry === null) {
            return;
        }
        $record = $this->owner()->admissionEnquiries()->find($enquiry);
        if (! $record || $record->status === 'converted' || $record->application()->withTrashed()->exists()) {
            $this->actionError = 'That enquiry is unavailable or has already been converted.';

            return;
        }
        $this->create();
        $this->enquiryId = $record->id;
        $names = preg_split('/\s+/', trim($record->student_name), 2);
        $this->form['first_name'] = Str::limit($names[0] ?? '', 100, '');
        $this->form['last_name'] = Str::limit($names[1] ?? '', 100, '');
        $this->form['phone'] = $record->phone;
        $this->form['email'] = (string) $record->email;
        $this->form['guardian_name'] = (string) $record->guardian_name;
        $this->form['academic_session_id'] = (string) ($record->academic_session_id ?? '');
        $this->form['course_id'] = (string) ($record->course_id ?? '');
        $this->notice = 'Details copied from enquiry '.$record->enquiry_no.'. Complete the remaining sections.';
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'statusFilter'], true)) {
            $this->resetPage();
        }
    }

    public function create(): void
    {
        $this->resetApplicationForm();
        $this->reset('editingId', 'enquiryId', 'notice', 'actionError');
        $this->tab = 'form';
    }

    public function showList(bool $bin = false): void
    {
        $this->resetApplicationForm();
        $this->reset('editingId', 'enquiryId', 'notice', 'actionError');
        $this->tab = 'list';
        $this->showBin = $bin;
        $this->resetPage();
    }

    public function edit(int $id): void
    {
        $application = $this->owner()->admissionApplications()->findOrFail($id);
        $this->reset('notice', 'actionError');
        if (! in_array($application->status, AdmissionApplication::EDITABLE_STATUSES, true)) {
            $this->actionError = 'Approved, rejected or registered applications cannot be edited.';

            return;
        }
        $this->resetApplicationForm();
        $this->editingId = $application->id;
        $this->enquiryId = null;
        $this->fillApplicationForm($application);
        $this->tab = 'form';
    }

    public function save(bool $submit = true): void
    {
        $owner = $this->owner();
        $application = $this->editingId === null ? null : $owner->admissionApplications()->findOrFail($this->editingId);
        $this->reset('notice', 'actionError');
        $data = $this->validateApplication($owner, $application);
        $saved = $this->persistApplication($owner, $application, $data, 'staff', $submit, $this->enquiryId, $owner->id);
        $this->resetApplicationForm();
        $this->reset('editingId', 'enquiryId');
        $this->tab = 'list';
        $this->showBin = false;
        $this->notice = 'Application '.$saved->application_no.($application ? ' updated.' : ($saved->status === 'draft' ? ' saved as draft.' : ' submitted.'));
    }

    public function toggleAcceptingApplications(): void
    {
        $organisation = $this->owner()->organisation()->firstOrFail();
        $organisation->forceFill([
            'accepting_applications' => ! $organisation->accepting_applications,
            'application_slug' => $organisation->application_slug ?? Organisation::newApplicationSlug($organisation->organization_name),
        ])->save();
        $this->reset('actionError');
        $this->notice = $organisation->accepting_applications ? 'The online application form is now open.' : 'The online application form is now closed.';
    }

    public function moveToBin(int $id): void
    {
        $application = $this->owner()->admissionApplications()->findOrFail($id);
        $this->reset('notice', 'actionError');
        if ($application->status === 'registered') {
            $this->actionError = 'Registered applications cannot be moved to the bin.';

            return;
        }
        $application->delete();
        $this->notice = 'Application moved to the bin.';
    }

    public function restore(int $id): void
    {
        $this->owner()->admissionApplications()->onlyTrashed()->findOrFail($id)->restore();
        $this->reset('actionError');
        $this->notice = 'Application restored.';
    }

    public function permanentlyDelete(int $id): void
    {
        $owner = $this->owner();
        $this->reset('notice', 'actionError');
        $paths = DB::transaction(function () use ($owner, $id) {
            $application = $owner->admissionApplications()->onlyTrashed()->lockForUpdate()->findOrFail($id);
            if ($owner->students()->withTrashed()->where('admission_application_id', $application->id)->exists()) {
                return null;
            }
            $paths = $application->documents()->pluck('file_path')->push($application->photo_path)->filter()->all();
            $application->forceDelete();

            return $paths;
        });
        if ($paths === null) {
            $this->actionError = 'This application belongs to a registered student and cannot be permanently deleted.';

            return;
        }
        foreach ($paths as $path) {
            if (! Storage::disk('local')->delete($path)) {
                report(new RuntimeException('An admission file could not be removed: '.$path));
            }
        }
        $this->notice = 'Application permanently deleted.';
    }

    public function render()
    {
        $owner = $this->owner();
        $search = trim($this->search);
        $organisation = $owner->cachedOrganisation();

        return view('livewire.admissions.applications', [
            'organisation' => $organisation,
            'applications' => $this->tab === 'list' ? $owner->admissionApplications()
                ->with(['course:id,course_name', 'academicSession:id,start_year,end_year'])
                ->when($this->showBin, fn ($query) => $query->onlyTrashed())
                ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                    ->whereLike('application_no', '%'.$search.'%')->orWhereLike('first_name', '%'.$search.'%')
                    ->orWhereLike('last_name', '%'.$search.'%')->orWhereLike('phone', '%'.$search.'%')))
                ->when(in_array($this->statusFilter, AdmissionApplication::STATUSES, true), fn ($query) => $query->where('status', $this->statusFilter))
                ->latest('id')->paginate(10) : null,
            'sessions' => $this->tab === 'form' ? $this->sessionOptions() : [],
            'courses' => $this->tab === 'form' ? $this->courseOptions() : [],
            'classes' => $this->tab === 'form' ? $this->classOptions($owner) : [],
            'editingApplication' => $this->editingId === null ? null : $owner->admissionApplications()->with('documents')->findOrFail($this->editingId),
        ]);
    }
}
