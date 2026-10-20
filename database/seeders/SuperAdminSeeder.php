<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Creates the first Super Admin on a fresh installation.
 *
 * There is no public sign-up anywhere in SMS v2, so the account that creates
 * schools has to come from somewhere else. The name, email and password are
 * read from the installation's own settings rather than written in here, so
 * no working credential is ever committed to the repository.
 *
 * Safe to run again: an account with the same email is left as it is, and its
 * password is not reset.
 */
class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('super-admin.email');
        $password = config('super-admin.password');

        if (blank($email) || blank($password)) {
            $this->command?->warn(
                'Skipped the Super Admin: set SUPER_ADMIN_EMAIL and SUPER_ADMIN_PASSWORD in .env first.'
            );

            return;
        }

        $user = User::firstOrCreate(
            ['email' => $email],
            [
                'name' => config('super-admin.name'),
                'password' => $password,
                'is_super_admin' => true,
            ],
        );

        $this->command?->info(
            $user->wasRecentlyCreated
                ? "Created the Super Admin: {$email}"
                : "The Super Admin already exists ({$email}), so it was left untouched."
        );
    }
}
