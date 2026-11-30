<?php

namespace App\Http\Controllers;

use App\Models\LearningMaterial;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AcademicContentController extends Controller
{
    public function index(Request $request): View|\Illuminate\Http\RedirectResponse
    {
        if (! $request->user()->cachedOrganisation()) {
            return redirect()->route('organisation.edit');
        }

        return view('academic-content', ['resource' => $request->route('resource')]);
    }

    public function download(Request $request, int $id): StreamedResponse
    {
        $material = $request->user()->learningMaterials()->where('material_type', 'file')->findOrFail($id);
        abort_unless($material instanceof LearningMaterial && $material->file_path !== null, 404);
        $stream = Storage::disk('local')->readStream($material->file_path);
        abort_unless(\is_resource($stream), 404);

        return response()->streamDownload(function () use ($stream) {
            fpassthru($stream);
            fclose($stream);
        }, basename($material->file_path));
    }
}
