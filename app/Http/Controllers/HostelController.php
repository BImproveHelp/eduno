<?php

namespace App\Http\Controllers;

use App\Models\HostelResident;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class HostelController extends Controller
{
    private const PAGES = [
        'floors' => ['Hostel Floors', 'hostel-floors'],
        'rooms' => ['Rooms and Beds', 'hostel-rooms'],
        'layout' => ['Bed Allocation', 'hostel-layout'],
        'reports' => ['Hostel Report', 'hostel-report'],
    ];

    public function index(Request $request): View|RedirectResponse
    {
        if (! $request->user()->cachedOrganisation()) {
            return redirect()->route('organisation.edit');
        }
        [$title, $component] = self::PAGES[$request->route('page')] ?? abort(404);

        return view('hostel', ['title' => $title, 'component' => $component]);
    }

    public function file(Request $request, int $id, string $kind): StreamedResponse
    {
        abort_unless($request->user()->cachedOrganisation() !== null, 403);
        $column = HostelResident::FILES[$kind] ?? abort(404);
        $resident = $request->user()->hostelResidents()->findOrFail($id);
        $path = $resident->getAttribute($column);
        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk('local');
        abort_unless($path && $disk->exists($path), 404);

        return $disk->response($path, $kind.'-'.$resident->id.'.'.pathinfo($path, PATHINFO_EXTENSION), [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
