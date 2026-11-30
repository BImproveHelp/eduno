<?php

namespace App\Http\Controllers;

use App\Models\Organisation;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicApplicationController extends Controller
{
    public function create(string $slug): View
    {
        $this->organisation($slug);

        return view('admissions.apply', ['slug' => $slug]);
    }

    public function status(string $slug): View
    {
        return view('admissions.status', ['organisation' => $this->organisation($slug, false), 'slug' => $slug, 'application' => null, 'checked' => false]);
    }

    public function checkStatus(Request $request, string $slug): View
    {
        $organisation = $this->organisation($slug, false);
        $data = $request->validate([
            'application_no' => ['required', 'string', 'max:30'],
            'date_of_birth' => ['required', 'date'],
        ], [], ['application_no' => 'application number', 'date_of_birth' => 'date of birth']);
        $application = $organisation->user->admissionApplications()
            ->where('application_no', strtoupper(trim($data['application_no'])))
            ->whereDate('date_of_birth', $data['date_of_birth'])
            ->where('status', '!=', 'draft')
            ->first(['id', 'application_no', 'first_name', 'last_name', 'status', 'submitted_at']);

        return view('admissions.status', ['organisation' => $organisation, 'slug' => $slug, 'application' => $application, 'checked' => true]);
    }

    private function organisation(string $slug, bool $mustAccept = true): Organisation
    {
        $organisation = Organisation::query()->where('application_slug', $slug)->first();
        abort_unless($organisation && (! $mustAccept || $organisation->accepting_applications), 404);

        return $organisation;
    }
}
