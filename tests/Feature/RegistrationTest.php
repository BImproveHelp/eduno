<?php

use App\Mail\RegistrationOtp;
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

test('registration stores a pending user and emails a code', function () {
    Mail::fake();

    $response = $this->post(route('register.store'), registrationDetails(['status' => 'active']));

    $user = User::where('email', 'jamie@example.com')->firstOrFail();
    $response->assertRedirect(route('otp'))->assertSessionHas('registration.user_id', $user->id);
    expect($user->status)->toBe('pending')
        ->and($user->phone)->toBe('+15551234567')
        ->and($user->otp)->toMatch('/^\d{6}$/')
        ->and(Hash::check('password123', $user->password))->toBeTrue();
    Mail::assertSent(RegistrationOtp::class, fn (RegistrationOtp $mail) => $mail->hasTo($user->email) && $mail->otp === $user->otp);
});

test('a newly registered user can verify the emailed code in the same session', function () {
    Mail::fake();
    $this->post(route('register.store'), registrationDetails())->assertRedirect(route('otp'));
    $user = User::where('email', 'jamie@example.com')->firstOrFail();

    $this->post(route('otp.verify'), ['otp' => $user->otp])->assertRedirect(route('login'));

    expect($user->fresh()->status)->toBe('active');
    Mail::assertSent(RegistrationOtp::class);
});

test('a matching pending registration gets a new code without changing credentials before verification', function () {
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

    $response->assertRedirect(route('otp'));
    $user->refresh();
    expect(User::count())->toBe(1)
        ->and($user->otp)->toMatch('/^\d{6}$/')
        ->and($user->otp_attempts)->toBe(0)
        ->and($user->name)->toBe('Original Name')
        ->and(Hash::check('original-password', $user->password))->toBeTrue();
    Mail::assertSent(RegistrationOtp::class, fn (RegistrationOtp $mail) => $mail->otp === $user->otp);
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
