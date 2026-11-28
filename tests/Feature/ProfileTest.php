<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('guests cannot read or update a profile', function () {
    $this->get(route('profile.edit'))->assertRedirect(route('login'));
    $this->put(route('profile.update'), ['name' => 'Changed'])->assertRedirect(route('login'));
});

test('the profile page displays the signed-in user and read-only contact fields', function () {
    $user = User::factory()->create(['phone' => '+15551234567']);

    $this->actingAs($user)->get(route('profile.edit'))
        ->assertOk()
        ->assertSee($user->name)
        ->assertSee($user->email)
        ->assertSee($user->phone)
        ->assertSee('Email (read-only)')
        ->assertSee('Phone number (read-only)')
        ->assertSee('aria-label="Menu groups"', false)
        ->assertSee('id="dashboard-navigation"', false)
        ->assertSee('id="main-content"', false)
        ->assertSee('aria-label="Breadcrumb"', false)
        ->assertSee('aria-current="page">Update profile', false)
        ->assertDontSee('Back to dashboard')
        ->assertSee(route('dashboard').'#overview', false);
    $this->get(route('dashboard'))->assertOk()->assertSee(route('profile.edit'));
});

test('name updates cannot change contact details, status or another users profile', function () {
    $user = User::factory()->create(['phone' => '+15551234567', 'status' => 'active']);
    $otherUser = User::factory()->create(['name' => 'Other User']);
    $oldPassword = $user->password;

    $this->actingAs($user)->put(route('profile.update'), [
        'name' => 'Updated Name',
        'email' => 'changed@example.com',
        'phone' => '+15550000000',
        'status' => 'pending',
        'id' => $otherUser->id,
        'user_id' => $otherUser->id,
    ])->assertRedirect(route('profile.edit'))->assertSessionHasNoErrors();

    $this->assertDatabaseHas('users', [
        'id' => $user->id,
        'name' => 'Updated Name',
        'email' => $user->email,
        'phone' => '+15551234567',
        'status' => 'active',
        'password' => $oldPassword,
    ]);
    $this->assertDatabaseHas('users', ['id' => $otherUser->id, 'name' => 'Other User']);
    $this->get(route('dashboard'))->assertOk()->assertSee('Updated Name');
});

test('a confirmed password change requires the current password and keeps the user signed in', function () {
    $user = User::factory()->create(['password' => 'old-password']);
    $oldToken = $user->remember_token;

    $this->actingAs($user)->put(route('profile.update'), [
        'name' => $user->name,
        'current_password' => 'old-password',
        'password' => 'new-password',
        'password_confirmation' => 'new-password',
    ])->assertRedirect(route('profile.edit'))->assertSessionHasNoErrors();

    $user->refresh();
    expect(Hash::check('new-password', $user->password))->toBeTrue()
        ->and(Hash::check('old-password', $user->password))->toBeFalse()
        ->and($user->remember_token === $oldToken)->toBeFalse();
    $this->assertAuthenticatedAs($user);
});

test('invalid password changes leave the account unchanged', function (array $input, string $field) {
    $user = User::factory()->create(['name' => 'Original Name', 'password' => 'old-password']);
    $oldPassword = $user->password;

    $this->actingAs($user)->from(route('profile.edit'))->put(route('profile.update'), array_merge([
        'name' => 'Changed Name',
        'current_password' => 'old-password',
        'password' => 'new-password',
        'password_confirmation' => 'new-password',
    ], $input))->assertRedirect(route('profile.edit'))->assertSessionHasErrors($field);

    $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => 'Original Name', 'password' => $oldPassword]);
})->with([
    'missing current password' => [['current_password' => ''], 'current_password'],
    'incorrect current password' => [['current_password' => 'wrong-password'], 'current_password'],
    'password confirmation mismatch' => [['password_confirmation' => 'different'], 'password'],
    'short new password' => [['password' => 'short', 'password_confirmation' => 'short'], 'password'],
]);

test('profile updates require a name', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->put(route('profile.update'), ['name' => ''])
        ->assertSessionHasErrors('name');

    $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => $user->name]);
});

test('profile validation errors are displayed inline beside the fields', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->from(route('profile.edit'))
        ->put(route('profile.update'), ['name' => '', 'password' => 'new-password', 'password_confirmation' => 'new-password'])
        ->assertRedirect(route('profile.edit'));

    $this->get(route('profile.edit'))->assertOk()
        ->assertSee('aria-describedby="name-error" aria-invalid="true"', false)
        ->assertSee('id="name-error" role="alert" class="mt-1 text-xs text-red-600"', false)
        ->assertSee('aria-describedby="current_password-error" aria-invalid="true"', false)
        ->assertSee('The name field is required.')
        ->assertSee('aria-invalid:border-red-600', false);
});

test('profile names are escaped when displayed', function () {
    $user = User::factory()->create(['name' => '<script>alert(1)</script>']);

    $this->actingAs($user)->get(route('profile.edit'))
        ->assertOk()
        ->assertSee($user->name)
        ->assertDontSee($user->name, false);
});
