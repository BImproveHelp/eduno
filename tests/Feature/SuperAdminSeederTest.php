<?php

use App\Models\SuperAdmin;
use Database\Seeders\SuperAdminSeeder;
use Illuminate\Support\Facades\Hash;

test('superadmin seeder creates an account using the private password prompts', function () {
    $password = 'example-password-123';

    $this->artisan('db:seed', ['--class' => SuperAdminSeeder::class])
        ->expectsOutput('Your password will not appear as you type. Type it and press Enter.')
        ->expectsQuestion('Choose a unique password (at least 12 characters).', $password)
        ->expectsQuestion('Confirm the password.', $password)
        ->assertSuccessful();

    $admin = SuperAdmin::query()->where('username', 'admin')->firstOrFail();
    expect(Hash::check($password, $admin->password))->toBeTrue();
});

test('superadmin seeder does not replace an existing account or its password', function () {
    $admin = SuperAdmin::query()->create([
        'username' => 'admin',
        'password' => 'original-password',
    ]);

    $this->artisan('db:seed', ['--class' => SuperAdminSeeder::class])
        ->assertSuccessful();

    expect(SuperAdmin::query()->count())->toBe(1)
        ->and(Hash::check('original-password', $admin->fresh()->password))->toBeTrue();
});

test('superadmin seeder fails when the password confirmation does not match', function () {
    $this->expectException(RuntimeException::class);
    $this->expectExceptionMessage('Superadmin account creation failed.');

    $this->artisan('db:seed', ['--class' => SuperAdminSeeder::class])
        ->expectsQuestion('Choose a unique password (at least 12 characters).', 'example-password-123')
        ->expectsQuestion('Confirm the password.', 'different-password-123')
        ->run();
});
