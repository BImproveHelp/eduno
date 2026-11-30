<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ClassManagementController extends Controller
{
    public function sessions(Request $request): View|RedirectResponse
    {
        if (! $request->user()->cachedOrganisation()) {
            return redirect()->route('organisation.edit');
        }

        return view('academic-sessions');
    }

    public function index(Request $request): View|RedirectResponse
    {
        if (! $request->user()->cachedOrganisation()) {
            return redirect()->route('organisation.edit');
        }

        return view('class-management', ['resource' => $request->route('resource')]);
    }
}
