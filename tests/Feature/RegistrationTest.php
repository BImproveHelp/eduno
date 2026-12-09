<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

function registrationDetails(array $overrides = []): array
{
    return array_merge([
        'name' => 'Jamie Davis',
        'email' => 'jamie@example.com',
        'phone' => '+15551234567',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ], $overrides);
}

test('the registration form offers the waitlist instead of direct account registration', function () {
    $this->get(route('register'))
        ->assertOk()
        ->assertSee('Join the waitlist')
        ->assertSee('our team will review your request')
        ->assertDontSee('>Register</button>', false);
});

test('registration stores a pending waitlist account without sending an OTP', function () {
    Mail::fake();

    $response = $this->post(route('register.store'), registrationDetails(['status' => 'active']));

    $user = User::where('email', 'jamie@example.com')->firstOrFail();
    $response->assertRedirect(route('waitlist.thanks'))->assertSessionMissing('registration');
    expect($user->status)->toBe('pending')
        ->and($user->phone)->toBe('+15551234567')
        ->and($user->otp)->toBeNull()
        ->and($user->otp_expires_at)->toBeNull()
        ->and(Hash::check('password123', $user->password))->toBeTrue();
    Mail::assertNothingSent();
});

test('a matching pending waitlist account keeps its original credentials and clears stale OTP data', function () {
    Mail::fake();
    $user = User::factory()->unverified()->create([
        'email' => 'jamie@example.com',
        'phone' => '+15551234567',
        'name' => 'Original Name',
        'password' => 'original-password',
        'status' => 'pending',
        'otp' => 'old',
        'otp_attempts' => 3,
    ]);

    $response = $this->post(route('register.store'), registrationDetails());

    $response->assertRedirect(route('waitlist.thanks'));
    $user->refresh();
    expect(User::count())->toBe(1)
        ->and($user->otp)->toBeNull()
        ->and($user->otp_attempts)->toBe(0)
        ->and($user->name)->toBe('Original Name')
        ->and(Hash::check('original-password', $user->password))->toBeTrue();
    Mail::assertNothingSent();
});

test('registration refuses an existing verified or mismatched account', function (array $existing, array $input) {
    Mail::fake();
    User::factory()->create($existing);

    $response = $this->from(route('register'))->post(route('register.store'), registrationDetails($input));

    $response->assertRedirect(route('register'))->assertSessionHasErrors('email');
    expect(User::count())->toBe(1);
    Mail::assertNothingSent();
})->with([
    'verified account' => [['email' => 'jamie@example.com', 'phone' => '+15551234567', 'status' => 'active'], []],
    'same email and different phone' => [['email' => 'jamie@example.com', 'phone' => '+15550000000', 'status' => 'pending', 'email_verified_at' => null], []],
    'same phone and different email' => [['email' => 'other@example.com', 'phone' => '+15551234567', 'status' => 'pending', 'email_verified_at' => null], []],
]);

test('registration validates required fields and password confirmation', function () {
    Mail::fake();

    $response = $this->post(route('register.store'), [
        'password' => 'password123',
        'password_confirmation' => 'different',
    ]);

    $response->assertSessionHasErrors(['name', 'email', 'phone', 'password']);
    expect(User::count())->toBe(0);
    Mail::assertNothingSent();
});

test('the waitlist confirmation page explains what happens next', function () {
    $this->get(route('waitlist.thanks'))
        ->assertOk()
        ->assertSee('Thank you for your interest.')
        ->assertSee('No verification code is needed right now.')
        ->assertSee(route('home'));
});

test('verification activates the account using credentials from the verifying session', function () {
    $user = User::factory()->unverified()->create([
        'status' => 'pending',
        'name' => 'Original Name',
        'password' => 'original-password',
        'otp' => '001234',
        'otp_expires_at' => now()->addMinutes(10),
    ]);

    $response = $this->withSession(['registration' => [
        'user_id' => $user->id,
        'name' => 'Jamie Davis',
        'password' => Hash::make('new-password'),
    ]])->post(route('otp.verify'), ['otp' => '001234']);

    $response->assertRedirect(route('login'))->assertSessionMissing('registration');
    $user->refresh();
    expect($user->status)->toBe('active')
        ->and($user->name)->toBe('Jamie Davis')
        ->and(Hash::check('new-password', $user->password))->toBeTrue()
        ->and($user->email_verified_at)->not->toBeNull()
        ->and($user->otp)->toBeNull();
});

test('incorrect codes count towards the verification attempt limit', function () {
    $user = User::factory()->unverified()->create([
        'status' => 'pending',
        'otp' => '001234',
        'otp_expires_at' => now()->addMinutes(10),
        'otp_attempts' => 4,
    ]);
    $session = ['registration' => ['user_id' => $user->id, 'name' => 'Jamie', 'password' => Hash::make('password123')]];

    $this->withSession($session)->post(route('otp.verify'), ['otp' => '999999'])->assertSessionHasErrors('otp');
    $this->withSession($session)->post(route('otp.verify'), ['otp' => '001234'])->assertSessionHasErrors('otp');

    expect($user->fresh()->otp_attempts)->toBe(5)
        ->and($user->fresh()->status)->toBe('pending');
});

test('expired codes cannot activate an account', function () {
    $user = User::factory()->unverified()->create([
        'status' => 'pending',
        'otp' => '001234',
        'otp_expires_at' => now()->subMinute(),
    ]);

    $response = $this->withSession(['registration' => [
        'user_id' => $user->id,
        'name' => 'Jamie',
        'password' => Hash::make('password123'),
    ]])->post(route('otp.verify'), ['otp' => '001234']);

    $response->assertSessionHasErrors('otp');
    expect($user->fresh()->status)->toBe('pending');
});

test('the OTP page renders for a pending registration session', function () {
    $user = User::factory()->unverified()->create(['status' => 'pending']);

    $this->withSession(['registration' => ['user_id' => $user->id]])
        ->get(route('otp'))
        ->assertOk()
        ->assertSee('OTP digit 1')
        ->assertSee('OTP digit 6');
});

test('verification requires a registration session', function () {
    $this->get(route('otp'))->assertRedirect(route('register'));
    $this->post(route('otp.verify'), ['otp' => '001234'])->assertRedirect(route('register'));
});
