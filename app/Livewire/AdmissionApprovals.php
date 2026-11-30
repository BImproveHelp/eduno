<?php

namespace App\Livewire;

use App\Livewire\Concerns\InteractsWithAdmissions;
use App\Models\AdmissionApplication;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class AdmissionApprovals extends Component
{
    use InteractsWithAdmissions, WithPagination;

    public string $statusFilter = 'pending';

    public string $sessionFilter = '';

    public string $courseFilter = '';

    public string $fromDate = '';

    public string $toDate = '';

    public string $search = '';

    #[Locked]
    public ?int $reviewingId = null;

    public string $remarks = '';

    public string $notice = '';

    public string $actionError = '';

    public function updated(string $property): void
    {
        if (in_array($property, ['statusFilter', 'sessionFilter', 'courseFilter', 'fromDate', 'toDate', 'search'], true)) {
            $this->resetPage();
        }
    }

    public function review(int $id): void
    {
        $application = $this->owner()->admissionApplications()->where('status', '!=', 'draft')->findOrFail($id);
        $this->reviewingId = $application->id;
        $this->remarks = (string) $application->review_remarks;
        $this->reset('notice', 'actionError');
        $this->resetValidation();
    }

    public function closeReview(): void
    {
        $this->reset('reviewingId', 'remarks');
        $this->resetValidation();
    }

    public function toggleVerified(int $documentId): void
    {
        abort_if($this->reviewingId === null, 404);
        $document = $this->owner()->admissionApplications()->findOrFail($this->reviewingId)->documents()->findOrFail($documentId);
        $document->update(['verified' => ! $document->verified]);
    }

    public function decide(string $decision): void
    {
        abort_unless(isset(AdmissionApplication::TRANSITIONS[$decision]) && $this->reviewingId !== null, 404);
        $owner = $this->owner();
        $this->reset('notice', 'actionError');
        $this->remarks = trim($this->remarks);
        $this->validate(
            ['remarks' => [$decision === 'rejected' ? 'required' : 'nullable', 'string', 'max:2000']],
            ['remarks.required' => 'Enter a reason before rejecting the application.'],
        );
        $application = DB::transaction(function () use ($owner, $decision) {
            $application = $owner->admissionApplications()->lockForUpdate()->findOrFail($this->reviewingId);
            if (! in_array($application->status, AdmissionApplication::TRANSITIONS[$decision], true)) {
                throw ValidationException::withMessages(['remarks' => 'An application that is '.Str::headline($application->status).' cannot be moved to '.Str::headline($decision).'.']);
            }
            $from = $application->status;
            $application->forceFill([
                'status' => $decision,
                'reviewed_by' => $owner->id,
                'reviewed_at' => now(),
                'review_remarks' => $this->remarks === '' ? null : $this->remarks,
            ])->save();
            $application->statusHistories()->create([
                'user_id' => $owner->id, 'from_status' => $from, 'to_status' => $decision,
                'remarks' => $this->remarks === '' ? null : $this->remarks, 'changed_by' => $owner->id,
            ]);

            return $application;
        });
        $this->notice = 'Application '.$application->application_no.' marked as '.Str::headline($decision).'.';
        if ($decision === 'approved' && ($warning = $this->seatWarning($application))) {
            $this->notice .= ' '.$warning;
        }
    }

    /** Seats are advisory: approval is allowed but staff are warned once capacity is reached. */
    protected function seatWarning(AdmissionApplication $application): ?string
    {
        $capacity = (int) $application->course()->value('seat_capacity');
        if ($capacity <= 0) {
            return null;
        }
        $taken = $this->owner()->admissionApplications()
            ->where('course_id', $application->course_id)
            ->where('academic_session_id', $application->academic_session_id)
            ->whereIn('status', ['approved', 'registered'])->count();

        return $taken > $capacity ? 'Warning: '.$taken.' approvals exceed the '.$capacity.' seats for this course and session.' : ($taken === $capacity ? 'Note: all '.$capacity.' seats for this course and session are now filled.' : null);
    }

    public function render()
    {
        $owner = $this->owner();
        $search = trim($this->search);
        $reviewing = $this->reviewingId === null ? null : $owner->admissionApplications()
            ->with(['course:id,course_name,course_code,seat_capacity', 'academicSession:id,start_year,end_year', 'academicClass:id,name', 'educations', 'documents', 'statusHistories'])
            ->findOrFail($this->reviewingId);
        $seats = null;
        if ($reviewing) {
            $seats = [
                'capacity' => (int) $reviewing->course?->seat_capacity,
                'taken' => $owner->admissionApplications()->where('course_id', $reviewing->course_id)
                    ->where('academic_session_id', $reviewing->academic_session_id)->whereIn('status', ['approved', 'registered'])->count(),
            ];
        }

        return view('livewire.admissions.approvals', [
            'applications' => $owner->admissionApplications()
                ->with(['course:id,course_name', 'academicSession:id,start_year,end_year'])
                ->where('status', '!=', 'draft')
                ->when($this->statusFilter === 'pending', fn ($query) => $query->whereIn('status', ['submitted', 'under_review']))
                ->when(in_array($this->statusFilter, AdmissionApplication::STATUSES, true), fn ($query) => $query->where('status', $this->statusFilter))
                ->when(ctype_digit($this->sessionFilter), fn ($query) => $query->where('academic_session_id', (int) $this->sessionFilter))
                ->when(ctype_digit($this->courseFilter), fn ($query) => $query->where('course_id', (int) $this->courseFilter))
                ->when($this->validDate($this->fromDate), fn ($query) => $query->whereDate('submitted_at', '>=', $this->fromDate))
                ->when($this->validDate($this->toDate), fn ($query) => $query->whereDate('submitted_at', '<=', $this->toDate))
                ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                    ->whereLike('application_no', '%'.$search.'%')->orWhereLike('first_name', '%'.$search.'%')
                    ->orWhereLike('last_name', '%'.$search.'%')->orWhereLike('phone', '%'.$search.'%')))
                ->orderBy('submitted_at')->orderBy('id')->paginate(10),
            'sessions' => $this->sessionOptions($owner),
            'courses' => $this->courseOptions($owner),
            'reviewing' => $reviewing,
            'seats' => $seats,
        ]);
    }

    private function validDate(string $value): bool
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1 && strtotime($value) !== false;
    }
}
