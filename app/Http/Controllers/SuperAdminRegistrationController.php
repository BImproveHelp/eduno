<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SuperAdminRegistrationController extends Controller
{
    public function index(Request $request): View
    {
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $search = trim($data['q'] ?? '');

        return view('superadmin.registrations', compact('search'));
    }

    public function data(Request $request): JsonResponse
    {
        $data = $request->validate([
            'draw' => ['required', 'integer', 'min:0'],
            'start' => ['required', 'integer', 'min:0'],
            'length' => ['required', 'integer', 'min:1', 'max:100'],
            'search.value' => ['nullable', 'string', 'max:100'],
            'order.0.column' => ['nullable', 'integer', 'min:0', 'max:4'],
            'order.0.dir' => ['nullable', 'in:asc,desc'],
        ]);
        $search = trim($data['search']['value'] ?? '');
        $columns = ['name', 'email', 'phone', 'created_at', 'status'];
        $sort = (int) ($data['order'][0]['column'] ?? 3);
        $direction = $data['order'][0]['dir'] ?? 'desc';
        $query = User::query();
        $total = (clone $query)->count();

        if ($search !== '') {
            $query->where(function ($query) use ($search) {
                $query->where('name', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%')
                    ->orWhere('phone', 'like', '%'.$search.'%')
                    ->orWhere('status', 'like', '%'.$search.'%');
            });
        }

        $filtered = $search === '' ? $total : (clone $query)->count();
        $rows = $query->orderBy($columns[$sort], $direction)->orderByDesc('id')
            ->offset((int) $data['start'])->limit((int) $data['length'])
            ->get(['id', 'name', 'email', 'phone', 'status', 'created_at']);

        return response()->json([
            'draw' => (int) $data['draw'],
            'recordsTotal' => $total,
            'recordsFiltered' => $filtered,
            'data' => $rows->map(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'created_at' => $user->created_at?->format('M j, Y'),
                'status' => $user->status,
            ])->all(),
        ]);
    }
}
