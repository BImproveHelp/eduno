<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudentAdmissionController extends Controller
{
    private const PAGES = [
        'enquiries' => ['Admission Enquiry', 'admission-enquiries'],
        'applications' => ['Online Application', 'admission-applications'],
        'approvals' => ['Admission Approval', 'admission-approvals'],
        'registrations' => ['Student Registration', 'student-registrations'],
        'student-ids' => ['Student ID Generation', 'student-id-generation'],
    ];

    public function index(Request $request): View|RedirectResponse
    {
        if (! $request->user()->cachedOrganisation()) {
            return redirect()->route('organisation.edit');
        }
        [$title, $component] = self::PAGES[$request->route('page')];

        return view('admissions.index', [
            'title' => $title,
            'component' => $component,
            'parameters' => $component === 'admission-applications' && ctype_digit((string) $request->query('enquiry')) ? ['enquiry' => (int) $request->query('enquiry')] : [],
        ]);
    }

    public function idCards(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $organisation = $user->cachedOrganisation();
        if (! $organisation) {
            return redirect()->route('organisation.edit');
        }
        $ids = collect(explode(',', (string) $request->query('ids')))->filter(fn ($id) => ctype_digit(trim($id)))->map(fn ($id) => (int) $id)->unique()->take(200)->values();
        abort_if($ids->isEmpty(), 404);
        $students = $user->students()->whereKey($ids)->whereNotNull('student_code')
            ->with(['course:id,course_name', 'academicClass:id,name', 'academicSection:id,name', 'academicSession:id,start_year,end_year', 'guardians'])
            ->orderBy('student_code')->get();
        abort_if($students->isEmpty(), 404);
        $months = $user->studentIdSetting?->card_valid_months;

        return view('admissions.id-cards', [
            'organisation' => $organisation,
            'students' => $students,
            'validUntil' => $months ? now()->addMonthsNoOverflow($months) : null,
        ]);
    }

    public function applicationPhoto(Request $request, int $id): StreamedResponse
    {
        return $this->file($this->owner($request)->admissionApplications()->withTrashed()->findOrFail($id)->photo_path);
    }

    public function applicationDocument(Request $request, int $id): StreamedResponse
    {
        $document = $this->owner($request)->admissionApplications()->withTrashed()
            ->join('admission_application_documents as documents', 'documents.admission_application_id', '=', 'admission_applications.id')
            ->where('documents.id', $id)->where('documents.user_id', $request->user()->id)
            ->firstOrFail(['documents.file_path', 'documents.original_name']);

        return $this->file($document->file_path, $document->original_name);
    }

    public function studentPhoto(Request $request, int $id): StreamedResponse
    {
        return $this->file($this->owner($request)->students()->withTrashed()->findOrFail($id)->photo_path);
    }

    public function studentDocument(Request $request, int $id): StreamedResponse
    {
        $document = $this->owner($request)->students()->withTrashed()
            ->join('student_documents as documents', 'documents.student_id', '=', 'students.id')
            ->where('documents.id', $id)->where('documents.user_id', $request->user()->id)
            ->firstOrFail(['documents.file_path', 'documents.original_name']);

        return $this->file($document->file_path, $document->original_name);
    }

    private function owner(Request $request): User
    {
        $user = $request->user();
        abort_unless($user->cachedOrganisation() !== null, 403);

        return $user;
    }

    private function file(?string $path, ?string $downloadName = null): StreamedResponse
    {
        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk('local');
        abort_unless($path && $disk->exists($path), 404);
        $headers = ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff'];

        return $downloadName === null
            ? $disk->response($path, headers: $headers)
            : $disk->response($path, $downloadName, $headers, 'attachment');
    }
}
