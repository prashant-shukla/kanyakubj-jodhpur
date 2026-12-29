<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/** Creates (or resets the password of) the admin named by ADMIN_EMAIL / ADMIN_PASSWORD in .env. */
class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        ['name' => $name, 'email' => $email, 'password' => $password] = config('samaj.admin');

        if (! $email || ! $password) {
            throw new RuntimeException('Set ADMIN_EMAIL and ADMIN_PASSWORD in .env first.');
        }

        User::updateOrCreate(['email' => $email], ['name' => $name, 'password' => $password]);

        $this->command?->info("Admin user ready: $email");
    }
}
