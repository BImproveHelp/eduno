<?php

namespace App\Livewire;

use App\Livewire\Concerns\InteractsWithAdmissions;
use App\Models\AdmissionEnquiry;
use App\Models\AdmissionEnquiryFollowUp;
use App\Support\DocumentNumber;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class AdmissionEnquiries extends Component
{
    use InteractsWithAdmissions, WithPagination;

    public array $form = [
        'student_name' => '', 'guardian_name' => '', 'phone' => '', 'email' => '', 'academic_session_id' => '',
        'course_id' => '', 'source' => 'walk_in', 'enquiry_date' => '', 'next_follow_up_on' => '', 'status' => 'new', 'notes' => '',
    ];

    public array $followUp = ['followed_up_on' => '', 'mode' => 'call', 'remark' => '', 'next_follow_up_on' => ''];

    #[Locked]
    public ?int $editingId = null;

    #[Locked]
    public ?int $followUpId = null;

    public string $tab = 'list';

    public bool $showBin = false;

    public string $search = '';

    public string $statusFilter = '';

    public bool $dueOnly = false;

    public string $notice = '';

    public string $actionError = '';

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'statusFilter', 'dueOnly'], true)) {
            $this->resetPage();
        }
    }

    public function create(): void
    {
        $this->resetForm();
        $this->form['enquiry_date'] = now()->toDateString();
        $this->tab = 'form';
    }

    public function showList(bool $bin = false): void
    {
        $this->resetForm();
        $this->tab = 'list';
        $this->showBin = $bin;
        $this->resetPage();
    }

    public function edit(int $id): void
    {
        $enquiry = $this->owner()->admissionEnquiries()->findOrFail($id);
        $this->resetForm();
        $this->editingId = $enquiry->id;
        foreach (array_keys($this->form) as $key) {
            $value = $enquiry->getAttribute($key);
            $this->form[$key] = $value instanceof \DateTimeInterface ? $value->format('Y-m-d') : (string) ($value ?? '');
        }
        $this->tab = 'form';
    }

    public function save(): void
    {
        $user = $this->owner();
        $enquiry = $this->editingId === null ? null : $user->admissionEnquiries()->findOrFail($this->editingId);
        $this->reset('notice', 'actionError');
        $data = $this->nullEmpty($this->validate([
            'form.student_name' => ['required', 'string', 'max:150'],
            'form.guardian_name' => ['nullable', 'string', 'max:150'],
            'form.phone' => ['required', 'string', 'regex:/^\+?[0-9]{7,15}$/'],
            'form.email' => ['nullable', 'email', 'max:255'],
            'form.academic_session_id' => ['nullable', 'integer', Rule::exists('academic_sessions', 'id')->where('user_id', $user->id)],
            'form.course_id' => ['nullable', 'integer', Rule::exists('courses', 'id')->where('user_id', $user->id)->whereNull('deleted_at')],
            'form.source' => ['required', Rule::in(AdmissionEnquiry::SOURCES)],
            'form.enquiry_date' => ['required', 'date', 'before_or_equal:today'],
            'form.next_follow_up_on' => ['nullable', 'date', 'after_or_equal:form.enquiry_date'],
            'form.status' => ['required', Rule::in($enquiry?->status === 'converted' ? AdmissionEnquiry::STATUSES : array_diff(AdmissionEnquiry::STATUSES, ['converted']))],
            'form.notes' => ['nullable', 'string', 'max:5000'],
        ], [
            'form.phone.regex' => 'Enter 7 to 15 digits, optionally starting with +.',
            'form.status.in' => 'An enquiry becomes converted only through Convert to application.',
        ], [
            'form.student_name' => 'student name', 'form.guardian_name' => 'guardian name', 'form.phone' => 'phone',
            'form.email' => 'email', 'form.academic_session_id' => 'academic session', 'form.course_id' => 'course',
            'form.source' => 'source', 'form.enquiry_date' => 'enquiry date', 'form.next_follow_up_on' => 'next follow-up date',
            'form.status' => 'status', 'form.notes' => 'notes',
        ])['form']);

        if ($enquiry) {
            $enquiry->update($data);
            $this->notice = 'Enquiry updated.';
        } else {
            $enquiry = DB::transaction(fn () => $user->admissionEnquiries()->create([
                ...$data, 'enquiry_no' => DocumentNumber::next($user->id, 'enquiry', 'ENQ'),
            ]));
            $this->notice = 'Enquiry '.$enquiry->enquiry_no.' created.';
        }
        $this->resetForm(keepNotice: true);
        $this->tab = 'list';
        $this->showBin = false;
    }

    public function openFollowUps(int $id): void
    {
        $enquiry = $this->owner()->admissionEnquiries()->findOrFail($id);
        $this->resetForm();
        $this->followUpId = $enquiry->id;
        $this->followUp['followed_up_on'] = now()->toDateString();
        $this->tab = 'follow-ups';
    }

    public function saveFollowUp(): void
    {
        $user = $this->owner();
        $enquiry = $user->admissionEnquiries()->findOrFail($this->followUpId);
        $this->reset('notice', 'actionError');
        if (in_array($enquiry->status, ['converted', 'closed'], true)) {
            $this->actionError = 'This enquiry is '.$enquiry->status.'. Reopen it before adding follow-ups.';

            return;
        }
        $data = $this->nullEmpty($this->validate([
            'followUp.followed_up_on' => ['required', 'date', 'before_or_equal:today'],
            'followUp.mode' => ['required', Rule::in(AdmissionEnquiryFollowUp::MODES)],
            'followUp.remark' => ['required', 'string', 'max:2000'],
            'followUp.next_follow_up_on' => ['nullable', 'date', 'after_or_equal:today'],
        ], [], [
            'followUp.followed_up_on' => 'follow-up date', 'followUp.mode' => 'mode',
            'followUp.remark' => 'remark', 'followUp.next_follow_up_on' => 'next follow-up date',
        ])['followUp']);
        DB::transaction(function () use ($user, $enquiry, $data) {
            $enquiry->followUps()->create([...$data, 'user_id' => $user->id]);
            $enquiry->update([
                'next_follow_up_on' => $data['next_follow_up_on'],
                'status' => $data['next_follow_up_on'] ? 'follow_up' : 'contacted',
            ]);
        });
        $this->reset('followUp');
        $this->followUp['followed_up_on'] = now()->toDateString();
        $this->resetValidation();
        $this->notice = 'Follow-up recorded.';
    }

    public function convert(int $id)
    {
        $enquiry = $this->owner()->admissionEnquiries()->findOrFail($id);
        if ($enquiry->status === 'converted' || $enquiry->application()->withTrashed()->exists()) {
            $this->actionError = 'This enquiry already has an application.';

            return null;
        }

        return $this->redirectRoute('admissions.applications', ['enquiry' => $enquiry->id], navigate: false);
    }

    public function moveToBin(int $id): void
    {
        $this->owner()->admissionEnquiries()->findOrFail($id)->delete();
        $this->reset('actionError');
        $this->notice = 'Enquiry moved to the bin.';
    }

    public function restore(int $id): void
    {
        $this->owner()->admissionEnquiries()->onlyTrashed()->findOrFail($id)->restore();
        $this->reset('actionError');
        $this->notice = 'Enquiry restored.';
    }

    public function permanentlyDelete(int $id): void
    {
        $enquiry = $this->owner()->admissionEnquiries()->onlyTrashed()->findOrFail($id);
        $this->reset('notice', 'actionError');
        if ($enquiry->application()->withTrashed()->exists()) {
            $this->actionError = 'This enquiry is linked to an application and cannot be permanently deleted.';

            return;
        }
        $enquiry->forceDelete();
        $this->notice = 'Enquiry permanently deleted.';
    }

    private function resetForm(bool $keepNotice = false): void
    {
        $this->reset('form', 'followUp', 'editingId', 'followUpId');
        if (! $keepNotice) {
            $this->reset('notice', 'actionError');
        }
        $this->resetValidation();
    }

    public function render()
    {
        $user = $this->owner();
        $search = trim($this->search);
        $query = $user->admissionEnquiries()->with('course:id,course_name')
            ->when($this->showBin, fn ($query) => $query->onlyTrashed())
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->whereLike('student_name', '%'.$search.'%')
                ->orWhereLike('phone', '%'.$search.'%')
                ->orWhereLike('enquiry_no', '%'.$search.'%')))
            ->when(in_array($this->statusFilter, AdmissionEnquiry::STATUSES, true), fn ($query) => $query->where('status', $this->statusFilter))
            ->when($this->dueOnly, fn ($query) => $query->whereNotIn('status', ['converted', 'closed'])
                ->whereNotNull('next_follow_up_on')->whereDate('next_follow_up_on', '<=', now()->toDateString()))
            ->orderByDesc('enquiry_date')->orderByDesc('id');

        return view('livewire.admissions.enquiries', [
            'enquiries' => $this->tab === 'list' ? $query->paginate(10) : null,
            'sessions' => $this->tab === 'form' ? $this->sessionOptions() : [],
            'courses' => $this->tab === 'form' ? $this->courseOptions() : [],
            'followUpEnquiry' => $this->followUpId === null ? null
                : $user->admissionEnquiries()->with(['followUps' => fn ($query) => $query->latest('followed_up_on')->latest('id')])->findOrFail($this->followUpId),
            'dueCount' => $user->admissionEnquiries()->whereNotIn('status', ['converted', 'closed'])
                ->whereNotNull('next_follow_up_on')->whereDate('next_follow_up_on', '<=', now()->toDateString())->count(),
        ]);
    }
}
