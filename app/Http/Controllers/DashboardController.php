<?php

namespace App\Http\Controllers;

use App\Support\DashboardOverview;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $organisation = $user->cachedOrganisation();

        return view('dashboard', [
            'organisation' => $organisation,
            'overview' => $organisation ? DashboardOverview::for($user) : null,
        ]);
    }
}
