<?php

namespace App\Console\Commands;

use App\Models\SuperAdmin;
use Illuminate\Console\Command;

class CreateSuperAdmin extends Command
{
    protected $signature = 'superadmin:create {username=admin}';

    protected $description = 'Create a superadmin account using a private password prompt';

    public function handle(): int
    {
        $username = trim((string) $this->argument('username'));

        if (! preg_match('/^[A-Za-z0-9._-]{3,100}$/', $username)) {
            $this->error('Username must be 3 to 100 characters and use letters, numbers, dots, underscores, or hyphens.');

            return self::FAILURE;
        }

        if (SuperAdmin::query()->where('username', $username)->exists()) {
            $this->error('That superadmin username already exists.');

            return self::FAILURE;
        }

        $this->line('Your password will not appear as you type. Type it and press Enter.');
        $password = $this->secret('Choose a unique password (at least 12 characters).');
        $confirmation = $this->secret('Confirm the password.');

        if (! is_string($password) || mb_strlen($password) < 12 || ! hash_equals($password, (string) $confirmation)) {
            $this->error('The password must be at least 12 characters and both entries must match.');

            return self::FAILURE;
        }

        SuperAdmin::query()->create([
            'username' => $username,
            'password' => $password,
        ]);

        $this->info('Superadmin account created.');

        return self::SUCCESS;
    }
}
