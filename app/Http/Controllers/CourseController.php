<?php

namespace App\Http\Controllers;

use App\Models\Course;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CourseController extends Controller
{
    public function index(Request $request): View|\Illuminate\Http\RedirectResponse
    {
        if (! $request->user()->cachedOrganisation()) {
            return redirect()->route('organisation.edit');
        }

        return view('courses');
    }

    public function data(Request $request): JsonResponse
    {
        abort_unless($request->user()->cachedOrganisation() !== null, 403);
        $data = $request->validate([
            'draw' => ['required', 'integer', 'min:0'],
            'start' => ['required', 'integer', 'min:0'],
            'length' => ['required', 'integer', 'min:1', 'max:100'],
            'bin' => ['required', 'boolean'],
            'search.value' => ['nullable', 'string', 'max:100'],
            'order.0.column' => ['nullable', 'integer', 'min:0', 'max:4'],
            'order.0.dir' => ['nullable', 'in:asc,desc'],
        ]);
        $user = $request->user();
        $bin = (bool) $data['bin'];
        $start = (int) $data['start'];
        $length = (int) $data['length'];
        $search = trim($data['search']['value'] ?? '');
        $sort = (int) ($data['order'][0]['column'] ?? 1);
        $direction = $data['order'][0]['dir'] ?? 'asc';
        $columns = ['course_code', 'course_name', 'course_name', 'course_type', 'status'];
        $query = $user->courses()->with('department:id,department_name');
        if ($bin) {
            $query->onlyTrashed();
        }

        $load = function () use ($query, $search, $columns, $sort, $direction, $start, $length) {
            $total = (clone $query)->count();
            if ($search !== '') {
                $query->where(function ($query) use ($search) {
                    $query->where('course_code', 'like', '%'.$search.'%')
                        ->orWhere('course_name', 'like', '%'.$search.'%')
                        ->orWhere('course_type', 'like', '%'.$search.'%');
                });
            }
            $filtered = $search === '' ? $total : (clone $query)->count();
            $rows = $query->orderBy($columns[$sort], $direction)->orderBy('id')
                ->offset($start)->limit($length)->get(['id', 'department_id', 'course_code', 'course_name', 'course_type', 'status']);

            return [
                'recordsTotal' => $total,
                'recordsFiltered' => $filtered,
                'data' => $rows->map(fn (Course $course) => [
                    'id' => $course->id,
                    'course_code' => $course->course_code,
                    'course_name' => $course->course_name,
                    'department' => $course->department->department_name,
                    'course_type' => $course->course_type,
                    'status' => $course->status ? 'Active' : 'Inactive',
                ])->all(),
            ];
        };

        $result = $start === 0 && $length === 10 && $search === '' && $sort === 1 && $direction === 'asc'
            ? Cache::remember(Course::listCacheKey($user->id, $bin), 300, $load)
            : $load();

        return response()->json(['draw' => (int) $data['draw'], ...$result]);
    }

    public function attachment(Request $request, int $id, string $kind): StreamedResponse
    {
        abort_unless($request->user()->cachedOrganisation() !== null, 403);
        abort_unless(in_array($kind, ['image', 'brochure'], true), 404);
        $course = $request->user()->courses()->withTrashed()->findOrFail($id);
        $path = $kind === 'image' ? $course->course_image : $course->course_brochure;
        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk('local');
        abort_unless($path && $disk->exists($path), 404);

        return $disk->response($path, headers: [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ], disposition: $kind === 'brochure' ? 'attachment' : 'inline');
    }
}
