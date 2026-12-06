<?php

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;

function updatesCommit(string $sha, string $message, string $date): array
{
    return [
        'sha' => $sha,
        'commit' => [
            'message' => $message,
            'author' => ['name' => 'Contributor'],
            'committer' => ['date' => $date],
        ],
        'author' => null,
    ];
}

test('guests see commits grouped newest first with escaped messages and GitHub links', function () {
    Http::preventStrayRequests();
    Http::fake([
        'https://api.github.com/repos/BImproveHelp/eduno/commits*' => Http::response([
            updatesCommit(str_repeat('a', 40), 'feat: add admissions', '2026-12-05T11:00:00Z'),
            updatesCommit(str_repeat('b', 40), "fix: improve navigation\n\n<script>alert('test')</script>", '2026-12-06T12:00:00Z'),
        ]),
    ]);

    $response = $this->get('/updates');

    $response->assertOk()
        ->assertSee('<title>Eduno | Updates</title>', false)
        ->assertSeeInOrder(['December 6, 2026', 'fix: improve navigation', 'December 5, 2026', 'feat: add admissions'])
        ->assertSee('12:00 UTC')
        ->assertSee('Contributor')
        ->assertSee('<script>alert(\'test\')</script>')
        ->assertDontSee('<script>alert(\'test\')</script>', false)
        ->assertSee('href="https://github.com/BImproveHelp/eduno/commit/'.str_repeat('b', 40).'"', false)
        ->assertSee('href="https://github.com/BImproveHelp/eduno/issues/new/choose"', false);
    Http::assertSentCount(1);
});

test('commit pages remain cached for five minutes and refresh after expiry', function () {
    Http::preventStrayRequests();
    Http::fake([
        'https://api.github.com/repos/BImproveHelp/eduno/commits*' => Http::sequence()
            ->push([updatesCommit(str_repeat('a', 40), 'First update', '2026-12-05T11:00:00Z')])
            ->push([updatesCommit(str_repeat('b', 40), 'New update', '2026-12-06T12:00:00Z')]),
    ]);

    $this->get('/updates')->assertOk()->assertSee('First update');
    $this->travel(299)->seconds();
    $this->get('/updates')->assertOk()->assertSee('First update');
    $this->travel(2)->seconds();
    $this->get('/updates')->assertOk()->assertSee('New update')->assertDontSee('First update');

    Http::assertSentCount(2);
});

test('older commit pages follow GitHub pagination and are cached separately', function () {
    Http::preventStrayRequests();
    Http::fake([
        'https://api.github.com/repos/BImproveHelp/eduno/commits*' => Http::sequence()
            ->push([updatesCommit(str_repeat('a', 40), 'Recent update', '2026-12-06T12:00:00Z')], 200, [
                'Link' => '<https://api.github.com/repos/BImproveHelp/eduno/commits?page=2>; rel="next"',
            ])
            ->push([updatesCommit(str_repeat('b', 40), 'Older update', '2026-12-05T11:00:00Z')]),
    ]);

    $this->get('/updates')->assertOk()->assertSee('href="'.route('updates').'?page=2"', false);
    $this->get('/updates?page=2')->assertOk()
        ->assertSee('Older update')
        ->assertDontSee('Recent update')
        ->assertSee('href="'.route('updates').'?page=1"', false)
        ->assertDontSee('href="'.route('updates').'?page=3"', false);

    Http::assertSentCount(2);
    Http::assertSent(fn ($request) => $request->url() === 'https://api.github.com/repos/BImproveHelp/eduno/commits?per_page=20&page=2');
});

test('an empty commit page shows an honest empty state', function () {
    Http::preventStrayRequests();
    Http::fake(['https://api.github.com/repos/BImproveHelp/eduno/commits*' => Http::response([])]);

    $this->get('/updates')->assertOk()
        ->assertSee('No commits on this page')
        ->assertDontSee('GitHub updates are temporarily unavailable');
    $this->getJson('/updates/latest')->assertOk()->assertExactJson(['commit' => null]);

    Http::assertSentCount(1);
});

test('GitHub failures are reported and show an unavailable state rather than an empty timeline', function (string $failure, string $exceptionClass) {
    Exceptions::fake();
    Http::preventStrayRequests();
    Http::fake([
        'https://api.github.com/repos/BImproveHelp/eduno/commits*' => match ($failure) {
            'rate-limit' => Http::response(['message' => 'API rate limit exceeded'], 403),
            'server-error' => Http::response([], 500),
            'connection' => Http::failedConnection(),
            'malformed' => Http::response(['unexpected' => 'payload']),
        },
    ]);

    $this->get('/updates')->assertServiceUnavailable()
        ->assertSee('GitHub updates are temporarily unavailable')
        ->assertSee('href="https://github.com/BImproveHelp/eduno/commits"', false)
        ->assertDontSee('No commits on this page');

    Exceptions::assertReported($exceptionClass);
})->with([
    ['rate-limit', RequestException::class],
    ['server-error', RequestException::class],
    ['connection', ConnectionException::class],
    ['malformed', UnexpectedValueException::class],
]);

test('invalid timeline page numbers are rejected before contacting GitHub', function (string $page) {
    Http::preventStrayRequests();

    $this->getJson('/updates?page='.$page)->assertUnprocessable()->assertJsonValidationErrors('page');

    Http::assertNothingSent();
})->with(['-1', 'invalid']);

test('the footer gets the latest commit from the same cached feed as the timeline', function () {
    Http::preventStrayRequests();
    Http::fake([
        'https://api.github.com/repos/BImproveHelp/eduno/commits*' => Http::response([
            updatesCommit(str_repeat('a', 40), 'Older update', '2026-12-05T11:00:00Z'),
            updatesCommit(str_repeat('b', 40), 'Latest fix', '2026-12-06T12:00:00Z'),
        ]),
    ]);

    $this->get('/updates')->assertOk();
    $this->getJson('/updates/latest')->assertOk()->assertExactJson([
        'commit' => [
            'title' => 'Latest fix',
            'date' => '2026-12-06T12:00:00Z',
            'url' => 'https://github.com/BImproveHelp/eduno/commit/'.str_repeat('b', 40),
        ],
    ]);

    Http::assertSentCount(1);
});

test('the latest commit endpoint reports GitHub failure instead of returning an empty success', function () {
    Exceptions::fake();
    Http::preventStrayRequests();
    Http::fake([
        'https://api.github.com/repos/BImproveHelp/eduno/commits*' => Http::response([], 503),
    ]);

    $this->getJson('/updates/latest')->assertServiceUnavailable()
        ->assertExactJson(['message' => 'The latest commit could not be loaded from GitHub.']);

    Exceptions::assertReported(RequestException::class);
});
