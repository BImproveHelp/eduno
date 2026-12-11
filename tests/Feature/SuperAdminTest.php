<?php

use App\Livewire\SuperAdminUsers;
use App\Models\SiteSetting;
use App\Models\SiteVisit;
use App\Models\SuperAdmin;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

function createSuperAdmin(): SuperAdmin
{
    return SuperAdmin::query()->create([
        'username' => 'admin',
        'password' => 'a-strong-password-123',
    ]);
}

test('superadmin login authenticates against its separate account table', function () {
    $admin = createSuperAdmin();
    expect(Hash::check('a-strong-password-123', $admin->password))->toBeTrue();

    $this->post(route('superadmin.login.store'), [
        'username' => 'admin',
        'password' => 'a-strong-password-123',
    ])->assertRedirect(route('superadmin.dashboard'));

    expect(auth('superadmin')->check())->toBeTrue()
        ->and(auth('web')->check())->toBeFalse();
});

test('superadmin pages reject guests and ordinary users', function () {
    $this->get(route('superadmin.dashboard'))->assertRedirect(route('superadmin.login'));

    $this->actingAs(User::factory()->create(), 'web')
        ->get(route('superadmin.registrations.index'))
        ->assertRedirect(route('superadmin.login'));
});

test('superadmin login rejects an incorrect password', function () {
    createSuperAdmin();

    $this->from(route('superadmin.login'))
        ->post(route('superadmin.login.store'), [
            'username' => 'admin',
            'password' => 'wrong-password',
        ])
        ->assertRedirect(route('superadmin.login'))
        ->assertSessionHasErrors('username');

    expect(auth('superadmin')->check())->toBeFalse();
});

test('superadmin can search users of every status without exposing credentials or OTP values', function (string $status) {
    $admin = createSuperAdmin();
    SiteVisit::query()->create([
        'visitor_hash' => str_repeat('a', 64),
        'first_seen_at' => now(),
        'last_seen_at' => now(),
    ]);
    $user = User::factory()->unverified()->create([
        'name' => 'Jamie Davis',
        'email' => 'jamie@example.com',
        'phone' => '+15550009876',
        'status' => $status,
        'otp' => '123456',
    ]);

    $this->actingAs($admin, 'superadmin')
        ->get(route('superadmin.dashboard'))
        ->assertOk()
        ->assertSee('Unique visitor sessions')
        ->assertSee('Waiting for activation');

    $this->actingAs($admin, 'superadmin')
        ->getJson(route('superadmin.registrations.data', [
            'draw' => 1, 'start' => 0, 'length' => 10, 'search' => ['value' => 'jamie@example.com'],
        ]))
        ->assertOk()
        ->assertJsonPath('recordsFiltered', 1)
        ->assertJsonPath('data.0.name', 'Jamie Davis')
        ->assertJsonPath('data.0.email', 'jamie@example.com')
        ->assertDontSee('123456')
        ->assertDontSee($user->password);
})->with(['pending', 'active', 'inactive']);

test('superadmin sees pending active and inactive users together', function () {
    $admin = createSuperAdmin();
    User::factory()->unverified()->create(['name' => 'Pending User', 'status' => 'pending']);
    User::factory()->create(['name' => 'Active User', 'status' => 'active']);
    User::factory()->create(['name' => 'Inactive User', 'status' => 'inactive']);

    $this->actingAs($admin, 'superadmin')
        ->get(route('superadmin.registrations.index'))
        ->assertOk()
        ->assertSee('data-user-table', false)
        ->assertSee(route('superadmin.registrations.data'));

    $this->getJson(route('superadmin.registrations.data', ['draw' => 1, 'start' => 0, 'length' => 10]))
        ->assertOk()
        ->assertJsonPath('recordsTotal', 3)
        ->assertJsonCount(3, 'data')
        ->assertJsonFragment(['name' => 'Pending User', 'status' => 'pending'])
        ->assertJsonFragment(['name' => 'Active User', 'status' => 'active'])
        ->assertJsonFragment(['name' => 'Inactive User', 'status' => 'inactive']);
});

test('superadmin dashboard charts daily registrations for the last 30 days', function () {
    $this->travelTo(now()->setDate(2026, 12, 6)->setTime(15, 0));
    $admin = createSuperAdmin();
    User::factory()->create(['created_at' => now()->subDays(30)]);
    User::factory()->create(['created_at' => now()->subDays(29)->startOfDay()]);
    User::factory()->count(2)->create(['created_at' => now()->subDay()]);
    User::factory()->create(['created_at' => now()->startOfDay()]);

    $chart = $this->actingAs($admin, 'superadmin')
        ->get(route('superadmin.dashboard'))
        ->assertOk()
        ->assertSee('data-registration-chart', false)
        ->viewData('registrationChart');

    expect($chart['labels'])->toHaveCount(30)
        ->and($chart['labels'][0])->toBe('Nov 7')
        ->and($chart['labels'][29])->toBe('Dec 6')
        ->and($chart['counts'][0])->toBe(1)
        ->and($chart['counts'][1])->toBe(0)
        ->and($chart['counts'][28])->toBe(2)
        ->and($chart['counts'][29])->toBe(1)
        ->and($chart['total'])->toBe(4);
});

test('superadmin account access updates are repeatable and keep users listed', function (string $originalStatus, int $active, string $expectedStatus) {
    $this->travelTo(now()->setDate(2026, 12, 6)->startOfDay());
    $admin = createSuperAdmin();
    $user = User::factory()->create([
        'status' => $originalStatus,
        'email_verified_at' => $originalStatus === 'pending' ? null : '2026-01-01 00:00:00',
        'otp' => '123456',
        'otp_expires_at' => now()->addMinutes(10),
        'otp_attempts' => 2,
    ]);
    $this->actingAs($admin, 'superadmin');

    $component = Livewire::test(SuperAdminUsers::class);
    $component->call('setActive', $user->id, $active)
        ->assertHasNoErrors()
        ->assertDispatched('user-table-refresh');
    $component->call('setActive', $user->id, $active)->assertHasNoErrors();

    $this->assertDatabaseHas('users', [
        'id' => $user->id,
        'status' => $expectedStatus,
        'email_verified_at' => $originalStatus === 'pending' ? '2026-12-06 00:00:00' : '2026-01-01 00:00:00',
        'otp' => $active ? null : '123456',
        'otp_expires_at' => $active ? null : '2026-12-06 00:10:00',
        'otp_attempts' => $active ? 0 : 2,
    ]);
    $this->getJson(route('superadmin.registrations.data', [
        'draw' => 1, 'start' => 0, 'length' => 10, 'search' => ['value' => $user->email],
    ]))
        ->assertOk()
        ->assertJsonPath('data.0.email', $user->email);
})->with([
    'activate pending' => ['pending', 1, 'active'],
    'reactivate inactive' => ['inactive', 1, 'active'],
    'deactivate active' => ['active', 0, 'inactive'],
]);

test('guests and ordinary users cannot read user data or access account actions', function (bool $signedIn) {
    $user = User::factory()->create(['status' => 'active']);
    if ($signedIn) {
        $this->actingAs($user, 'web');
    }

    $this->getJson(route('superadmin.registrations.data', ['draw' => 1, 'start' => 0, 'length' => 10]))
        ->assertUnauthorized();
    Livewire::test(SuperAdminUsers::class)->assertForbidden();

    $this->assertDatabaseHas('users', ['id' => $user->id, 'status' => 'active']);
})->with(['guest' => false, 'ordinary user' => true]);

test('invalid account access requests show an error without changing the user', function (mixed $active, string $message) {
    $admin = createSuperAdmin();
    $user = User::factory()->create(['status' => 'active']);

    $this->actingAs($admin, 'superadmin');

    Livewire::test(SuperAdminUsers::class)
        ->call('setActive', $user->id, $active)
        ->assertHasErrors(['active'])
        ->assertSee($message);

    $this->assertDatabaseHas('users', ['id' => $user->id, 'status' => 'active']);
})->with([
    'missing value' => [null, 'The active field is required.'],
    'invalid value' => ['invalid', 'The active field must be true or false.'],
]);

test('an already mounted users component refuses account changes after superadmin logout', function () {
    $this->actingAs(createSuperAdmin(), 'superadmin');
    $user = User::factory()->create(['status' => 'active']);
    $component = Livewire::test(SuperAdminUsers::class);
    auth('superadmin')->logout();

    $component->call('setActive', $user->id, false)->assertForbidden();

    $this->assertDatabaseHas('users', ['id' => $user->id, 'status' => 'active']);
});

test('the users datatable sorts paginates and returns only public account fields', function () {
    $this->freezeTime();
    $admin = createSuperAdmin();
    User::factory()->create(['name' => 'Alpha', 'status' => 'pending']);
    $middle = User::factory()->create(['name' => 'Bravo', 'status' => 'inactive']);
    User::factory()->create(['name' => 'Charlie', 'status' => 'active']);

    $this->actingAs($admin, 'superadmin')
        ->getJson(route('superadmin.registrations.data', [
            'draw' => 7, 'start' => 1, 'length' => 1, 'order' => [['column' => 0, 'dir' => 'asc']],
        ]))
        ->assertOk()
        ->assertExactJson([
            'draw' => 7, 'recordsTotal' => 3, 'recordsFiltered' => 3,
            'data' => [[
                'id' => $middle->id, 'name' => 'Bravo', 'email' => $middle->email,
                'phone' => null, 'created_at' => now()->format('M j, Y'), 'status' => 'inactive',
            ]],
        ]);

    $this->getJson(route('superadmin.registrations.data', [
        'draw' => 8, 'start' => 0, 'length' => 100, 'search' => ['value' => 'pending'],
    ]))->assertOk()->assertJsonPath('recordsFiltered', 1)->assertJsonPath('data.0.name', 'Alpha');
});

test('the users datatable rejects invalid limits and sort columns', function (array $parameters, string $field) {
    $this->actingAs(createSuperAdmin(), 'superadmin');

    $this->getJson(route('superadmin.registrations.data', array_replace(
        ['draw' => 1, 'start' => 0, 'length' => 10], $parameters,
    )))->assertUnprocessable()->assertJsonValidationErrors($field);
})->with([
    'oversized page' => [['length' => 101], 'length'],
    'unbounded page' => [['length' => -1], 'length'],
    'unknown column' => [['order' => [['column' => 5, 'dir' => 'asc']]], 'order.0.column'],
]);

test('superadmin can activate a pending account and activation clears stale OTP fields', function () {
    $admin = createSuperAdmin();
    $pending = User::factory()->unverified()->create([
        'status' => 'pending',
        'otp' => '123456',
        'otp_expires_at' => now()->addMinutes(10),
        'otp_attempts' => 2,
    ]);

    $this->actingAs($admin, 'superadmin')
        ->post(route('superadmin.registrations.activate', $pending))
        ->assertRedirect();

    $pending->refresh();
    expect($pending->status)->toBe('active')
        ->and($pending->email_verified_at)->not->toBeNull()
        ->and($pending->otp)->toBeNull()
        ->and($pending->otp_expires_at)->toBeNull()
        ->and($pending->otp_attempts)->toBe(0);
});

test('superadmin cannot activate an account that is no longer pending', function () {
    $admin = createSuperAdmin();
    $active = User::factory()->create(['status' => 'active']);

    $this->actingAs($admin, 'superadmin')
        ->post(route('superadmin.registrations.activate', $active))
        ->assertRedirect()
        ->assertSessionHas('error', 'This account is no longer waiting for activation.');

    expect($active->fresh()->status)->toBe('active');
});

test('superadmin landing settings only accept known analytics identifiers and render escaped metadata', function () {
    $admin = createSuperAdmin();
    $this->actingAs($admin, 'superadmin');

    $this->put(route('superadmin.settings.update'), [
        'meta_title' => '<script>alert(1)</script>',
        'meta_description' => 'A safe description.',
        'og_image_url' => 'https://example.com/social.png',
        'google_analytics_id' => 'G-ABC1234567',
        'meta_pixel_id' => '123456789012345',
    ])->assertRedirect();

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertSee('G-ABC1234567')
        ->assertSee('123456789012345');

    $this->from(route('superadmin.settings.edit'))
        ->put(route('superadmin.settings.update'), [
            'meta_title' => 'Test',
            'meta_description' => 'Test description',
            'og_image_url' => '',
            'google_analytics_id' => '"><script>alert(1)</script>',
            'meta_pixel_id' => '',
        ])
        ->assertRedirect(route('superadmin.settings.edit'))
        ->assertSessionHasErrors('google_analytics_id');

    expect(SiteSetting::query()->where('key', 'google_analytics_id')->value('value'))
        ->toBe('G-ABC1234567');
});

test('public landing requests create anonymous visit counts', function () {
    $this->get(route('home'))->assertOk();

    expect(SiteVisit::query()->count())->toBe(1);
});
