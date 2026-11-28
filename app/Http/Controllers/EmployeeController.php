<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EmployeeController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        if (! $request->user()->cachedOrganisation()) {
            return redirect()->route('organisation.edit');
        }

        return view('employees', ['category' => $request->route('category')]);
    }

    public function data(Request $request): JsonResponse
    {
        abort_unless($request->user()->cachedOrganisation() !== null, 403);
        $data = $request->validate([
            'category' => ['required', Rule::in(Employee::CATEGORIES)],
            'draw' => ['required', 'integer', 'min:0'],
            'start' => ['required', 'integer', 'min:0'],
            'length' => ['required', 'integer', 'min:1', 'max:100'],
            'bin' => ['required', 'boolean'],
            'search.value' => ['nullable', 'string', 'max:100'],
            'order.0.column' => ['nullable', 'integer', 'min:0', 'max:4'],
            'order.0.dir' => ['nullable', 'in:asc,desc'],
        ]);
        $user = $request->user();
        $category = $data['category'];
        $bin = (bool) $data['bin'];
        $start = (int) $data['start'];
        $length = (int) $data['length'];
        $search = trim($data['search']['value'] ?? '');
        $sort = (int) ($data['order'][0]['column'] ?? 1);
        $direction = $data['order'][0]['dir'] ?? 'asc';
        $columns = ['employee_code', 'first_name', 'first_name', 'first_name', 'status'];
        $query = $user->employees()->where('category', $category)
            ->with(['department:id,department_name', 'designation:id,designation_name']);
        if ($bin) {
            $query->onlyTrashed();
        }
        $load = function () use ($query, $search, $columns, $sort, $direction, $start, $length) {
            $total = (clone $query)->count();
            if ($search !== '') {
                $query->where(fn ($query) => $query->where('employee_code', 'like', '%'.$search.'%')
                    ->orWhere('first_name', 'like', '%'.$search.'%')
                    ->orWhere('last_name', 'like', '%'.$search.'%'));
            }
            $filtered = $search === '' ? $total : (clone $query)->count();
            $rows = $query->orderBy($columns[$sort], $direction)->orderBy('id')->offset($start)->limit($length)
                ->get(['id', 'department_id', 'designation_id', 'employee_code', 'first_name', 'middle_name', 'last_name', 'status']);

            return [
                'recordsTotal' => $total,
                'recordsFiltered' => $filtered,
                'data' => $rows->map(fn (Employee $employee) => [
                    'id' => $employee->id,
                    'employee_code' => $employee->employee_code,
                    'name' => implode(' ', array_filter([$employee->first_name, $employee->middle_name, $employee->last_name], fn ($name) => $name !== null && $name !== '')),
                    'department' => $employee->department->department_name,
                    'designation' => $employee->designation->designation_name,
                    'status' => ucfirst($employee->status),
                ])->all(),
            ];
        };
        $result = $start === 0 && $length === 10 && $search === '' && $sort === 1 && $direction === 'asc'
            ? Cache::remember(Employee::listCacheKey($user->id, $category, $bin), 300, $load)
            : $load();

        return response()->json(['draw' => (int) $data['draw'], ...$result]);
    }

    public function photo(Request $request, int $id): StreamedResponse
    {
        abort_unless($request->user()->cachedOrganisation() !== null, 403);
        $employee = $request->user()->employees()->withTrashed()->findOrFail($id);
        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk('local');
        abort_unless($employee->photo && $disk->exists($employee->photo), 404);

        return $disk->response($employee->photo, headers: [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function resume(Request $request, int $id): StreamedResponse
    {
        abort_unless($request->user()->cachedOrganisation() !== null, 403);
        $employee = $request->user()->employees()->withTrashed()->findOrFail($id);
        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk('local');
        abort_unless($employee->resume && $disk->exists($employee->resume), 404);

        return $disk->response($employee->resume, headers: [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ], disposition: 'attachment');
    }
}
