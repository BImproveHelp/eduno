<?php

namespace App\Http\Controllers;

use App\Http\Requests\OrganisationRequest;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class OrganisationController extends Controller
{
    public function edit(Request $request): View
    {
        return view('organisation', ['organisation' => $request->user()->cachedOrganisation()]);
    }

    public function update(OrganisationRequest $request): RedirectResponse
    {
        $data = $request->safe()->except('organization_logo');
        $existing = $request->user()->organisation()->first();
        $oldLogo = $existing?->organization_logo;
        $newLogo = null;

        if ($request->hasFile('organization_logo')) {
            $newLogo = $request->file('organization_logo')->store('organisation-logos', 'local');

            if ($newLogo === false) {
                throw new RuntimeException('The organisation logo could not be stored. Please try again.');
            }

            $data['organization_logo'] = $newLogo;
        }

        try {
            DB::transaction(fn () => $request->user()->organisation()->updateOrCreate([], $data));
        } catch (Throwable $exception) {
            if ($newLogo && ! Storage::disk('local')->delete($newLogo)) {
                report(new RuntimeException('The unused organisation logo could not be removed.'));
            }

            throw $exception;
        }

        if ($newLogo && $oldLogo && ! Storage::disk('local')->delete($oldLogo)) {
            throw new RuntimeException('Organisation details were saved, but the previous logo could not be removed.');
        }

        return redirect()->route('dashboard')->with('status', 'Organisation information saved. Your registration is complete.');
    }

    public function logo(Request $request): StreamedResponse
    {
        $organisation = $request->user()->organisation()->firstOrFail();
        $path = $organisation->organization_logo;
        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk('local');

        abort_unless($path && $disk->exists($path), 404);

        return $disk->response($path, headers: ['Cache-Control' => 'private, no-store']);
    }
}
