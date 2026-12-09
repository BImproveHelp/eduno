<?php

use App\Models\User;
use Illuminate\Auth\SessionGuard;

test('the login form is available at the dedicated login URL', function () {
    $this->get('/login')->assertOk()
        ->assertSee('<title>Eduno | Login</title>', false)
        ->assertSee('action="'.route('login.store').'"', false)
        ->assertSee('name="password"', false);
});

test('a verified active user can log in and clear pending registration details', function () {
    $user = User::factory()->create(['email' => 'jamie@example.com', 'status' => 'active']);

    $response = $this->withSession(['registration' => ['user_id' => 999]])
        ->post(route('login.store'), ['email' => 'JAMIE@example.com', 'password' => 'password']);

    $response->assertRedirect(route('dashboard'))->assertSessionMissing('registration');
    $this->assertAuthenticatedAs($user);
});

test('login returns the user to the protected page they requested', function () {
    User::factory()->create(['email' => 'jamie@example.com', 'status' => 'active']);
    $destination = route('dashboard').'#management';

    $response = $this->withSession(['url.intended' => $destination])
        ->post(route('login.store'), ['email' => 'jamie@example.com', 'password' => 'password']);

    $response->assertRedirect($destination);
    $this->assertAuthenticated();
});

test('remember me issues a persistent authentication cookie', function () {
    $user = User::factory()->create(['email' => 'jamie@example.com', 'status' => 'active']);
    /** @var SessionGuard $guard */
    $guard = auth()->guard('web');

    $response = $this->post(route('login.store'), [
        'email' => 'jamie@example.com',
        'password' => 'password',
        'remember' => '1',
    ]);

    $response->assertRedirect(route('dashboard'))
        ->assertCookie($guard->getRecallerName());
    $this->assertAuthenticatedAs($user);
});

test('login refuses invalid credentials and accounts that are not active and verified', function (array $attributes, string $password) {
    User::factory()->create(array_merge(['email' => 'jamie@example.com', 'status' => 'active'], $attributes));

    $response = $this->from(route('login'))->post(route('login.store'), [
        'email' => 'jamie@example.com',
        'password' => $password,
    ]);

    $response->assertRedirect(route('login'))->assertSessionHasErrors([
        'email' => 'Unable to log in. Check your credentials and make sure your email is verified and your account is active.',
    ]);
    $this->assertGuest();
})->with([
    'wrong password' => [[], 'wrong-password'],
    'pending registration' => [['status' => 'pending', 'email_verified_at' => null], 'password'],
    'unverified active account' => [['email_verified_at' => null], 'password'],
    'inactive verified account' => [['status' => 'inactive'], 'password'],
]);

test('login validates required credentials', function () {
    $response = $this->post(route('login.store'), []);

    $response->assertSessionHasErrors(['email', 'password']);
    $this->assertGuest();
});

test('login displays required field errors inline with invalid input styling', function () {
    $this->from(route('login'))->post(route('login.store'), [])->assertRedirect(route('login'));

    $this->get(route('login'))->assertOk()
        ->assertSee('aria-describedby="email-error" aria-invalid="true"', false)
        ->assertSee('aria-describedby="password-error" aria-invalid="true"', false)
        ->assertSee('id="email-error" role="alert"', false)
        ->assertSee('id="password-error" role="alert"', false)
        ->assertSee('The email field is required.')
        ->assertSee('The password field is required.')
        ->assertSee('aria-invalid:border-red-600', false);
});

test('login displays invalid credential errors below the email input', function () {
    $this->from(route('login'))->post(route('login.store'), [
        'email' => 'unknown@example.com',
        'password' => 'incorrect',
    ])->assertRedirect(route('login'));

    $this->get(route('login'))->assertOk()
        ->assertSee('aria-describedby="email-error" aria-invalid="true"', false)
        ->assertSee('Unable to log in. Check your credentials and make sure your email is verified and your account is active.');
});

test('login attempts are rate limited', function () {
    for ($i = 0; $i < 5; $i++) {
        $this->post(route('login.store'), [
            'email' => 'unknown@example.com',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');
    }

    $this->post(route('login.store'), [
        'email' => 'unknown@example.com',
        'password' => 'wrong-password',
    ])->assertTooManyRequests();

    $this->assertGuest();
});

test('guests cannot access the dashboard', function () {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
    $this->assertGuest();
});

test('the dashboard displays and escapes the signed-in user name', function () {
    $user = User::factory()->create(['name' => '<script>alert(1)</script>', 'status' => 'active']);

    $this->actingAs($user)->get(route('dashboard'))
        ->assertOk()
        ->assertSee($user->name)
        ->assertDontSee($user->name, false)
        ->assertSee(route('logout'));
});

test('signed-in users are redirected away from login and registration pages', function () {
    $user = User::factory()->create(['status' => 'active']);
    $this->actingAs($user);

    $this->get(route('login'))->assertRedirect(route('dashboard'));
    $this->get(route('register'))->assertRedirect(route('dashboard'));
});

test('logout ends authentication and clears the session', function () {
    $user = User::factory()->create(['status' => 'active']);

    $response = $this->actingAs($user)->withSession(['private-data' => 'value'])
        ->post(route('logout'));

    $response->assertRedirect(route('login'))->assertSessionMissing('private-data');
    $this->assertGuest();
    $this->get(route('dashboard'))->assertRedirect(route('login'));
});

test('deactivation ends an existing session before protected reads or writes', function (string $method, string $route, array $payload) {
    $user = User::factory()->create(['name' => 'Original Name', 'status' => 'active']);
    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ])->assertRedirect(route('dashboard'));
    $user->status = 'inactive';
    $user->save();
    $this->app['auth']->forgetGuards();

    $this->withSession(['private-data' => 'value'])
        ->call($method, route($route), $payload)
        ->assertRedirect(route('login'))
        ->assertSessionMissing('private-data')
        ->assertSessionHasErrors([
            'email' => 'Your account is not active or verified. Please contact the team for access.',
        ]);

    $this->assertGuest('web');
    $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => 'Original Name', 'status' => 'inactive']);
})->with([
    'dashboard read' => ['GET', 'dashboard', []],
    'profile write' => ['PUT', 'profile.update', ['name' => 'Changed Name', 'email' => 'changed@example.com']],
]);
