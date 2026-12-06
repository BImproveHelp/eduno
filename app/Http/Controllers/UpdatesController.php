<?php

namespace App\Http\Controllers;

use App\Support\GitHubCommits;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Config;
use Illuminate\View\View;
use UnexpectedValueException;

class UpdatesController extends Controller
{
    public function __invoke(Request $request, GitHubCommits $github): View|Response
    {
        $request->validate(['page' => ['sometimes', 'integer', 'min:1']]);
        $page = $request->integer('page', 1);
        try {
            $feed = $github->page($page);
        } catch (ConnectionException|RequestException|UnexpectedValueException $exception) {
            report($exception);

            return response()->view('updates', [
                'commits' => null,
                'error' => 'Updates could not be loaded from GitHub right now. Please try again later or view the commit history on GitHub.',
            ], 503);
        }

        $items = collect($feed['commits'])->map(fn (array $commit) => [
            ...$commit,
            'date' => CarbonImmutable::parse($commit['date']),
        ]);
        $commits = (new Paginator($items, GitHubCommits::PER_PAGE, $page, [
            'path' => route('updates'),
        ]))->hasMorePagesWhen($feed['has_more']);

        return view('updates', ['commits' => $commits, 'error' => null]);
    }

    public function latest(GitHubCommits $github): JsonResponse
    {
        try {
            $commit = $github->page(1)['commits'][0] ?? null;
        } catch (ConnectionException|RequestException|UnexpectedValueException $exception) {
            report($exception);

            return response()->json(['message' => 'The latest commit could not be loaded from GitHub.'], 503);
        }

        return response()->json([
            'commit' => $commit === null ? null : [
                'title' => $commit['title'],
                'date' => $commit['date'],
                'url' => 'https://github.com/'.Config::string('services.github.repository').'/commit/'.$commit['sha'],
            ],
        ]);
    }
}
