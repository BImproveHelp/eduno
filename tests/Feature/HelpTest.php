<?php

use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;

function helpCommit(string $sha, string $message, string $date): array
{
    return [
        'sha' => $sha,
        'commit' => ['message' => $message, 'author' => ['name' => 'Contributor'], 'committer' => ['date' => $date]],
    ];
}

test('help describes every module and lists commits newest first with pagination', function () {
    Http::preventStrayRequests();
    Http::fake([
        'https://api.github.com/repos/BImproveHelp/eduno/commits?per_page=20&page=2' => Http::response([
            helpCommit(str_repeat('c', 40), 'chore: older work', '2026-12-01T09:00:00Z'),
        ]),
        'https://api.github.com/repos/BImproveHelp/eduno/commits*' => Http::response([
            helpCommit(str_repeat('a', 40), 'feat: add hostel', '2026-12-05T11:00:00Z'),
            helpCommit(str_repeat('b', 40), 'fix: help page', '2026-12-08T12:00:00Z'),
        ], 200, ['Link' => '<https://api.github.com/x?page=2>; rel="next"']),
    ]);
    $user = User::factory()->create(['enabled_modules' => ['hostel']]);

    $this->get(route('help'))->assertRedirect(route('login'));

    $this->actingAs($user)->get(route('help'))->assertOk()
        ->assertSee('About Eduno')
        ->assertSeeInOrder(['What Eduno can do', 'Organization Management', 'Turned off', 'Hostel Management', 'Bed Allocation', 'Inventory &amp; Asset Management', 'Turned off'], false)
        ->assertSeeInOrder(['fix: help page', 'feat: add hostel'])
        ->assertSee('href="'.route('help', ['page' => 2]).'#updates"', false);

    $this->actingAs($user)->get(route('help', ['page' => 2]))->assertOk()
        ->assertSee('chore: older work')->assertDontSee('feat: add hostel');
});

test('help still opens when GitHub is unavailable', function () {
    Exceptions::fake();
    Http::fake(['https://api.github.com/*' => Http::failedConnection()]);

    $this->actingAs(User::factory()->create())->get(route('help'))->assertOk()
        ->assertSee('What Eduno can do')
        ->assertSee('Updates could not be loaded from GitHub right now. Please try again later.');
    Exceptions::assertReported(ConnectionException::class);
});
