<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\GitHubCommits;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Request;
use Illuminate\View\View;
use UnexpectedValueException;

class HelpController extends Controller
{
    public function __invoke(Request $request, GitHubCommits $github): View
    {
        $request->validate(['page' => ['sometimes', 'integer', 'min:1']]);
        /** @var User $user */
        $user = $request->user();

        try {
            $commits = $github->paginate($request->integer('page', 1), route('help'), 'updates');
            $error = null;
        } catch (ConnectionException|RequestException|UnexpectedValueException $exception) {
            report($exception);
            $commits = null;
            $error = 'Updates could not be loaded from GitHub right now. Please try again later.';
        }

        return view('help', [
            'modules' => config('navigation'),
            'enabledModules' => array_keys($user->navigationGroups()),
            'commits' => $commits,
            'error' => $error,
        ]);
    }
}
