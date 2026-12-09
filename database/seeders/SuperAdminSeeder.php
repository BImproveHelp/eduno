<?php

namespace Database\Seeders;

use App\Models\SuperAdmin;
use Illuminate\Database\Seeder;
use RuntimeException;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        if (SuperAdmin::query()->where('username', 'admin')->exists()) {
            $this->command?->info('Superadmin account already exists; no changes made.');

            return;
        }

        if ($this->command === null) {
            throw new RuntimeException('Run this seeder from the console to create the superadmin account.');
        }

        if ($this->command->call('superadmin:create', ['username' => 'admin']) !== 0) {
            throw new RuntimeException('Superadmin account creation failed.');
        }
    }
}
