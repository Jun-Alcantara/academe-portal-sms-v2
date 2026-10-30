<?php

namespace Database\Seeders;

use App\Models\School;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Makes a School Admin to sign in as on a developer's own machine, for
 * checking a school's screens by hand.
 *
 * Staff accounts otherwise only come from an invitation. The school, email
 * and password are read from the installation's own settings, never written
 * in here, so no working credential is committed to the repository.
 *
 * Does nothing outside a local installation. Safe to run again: an account
 * with the same email is left as it is, and its password is not reset.
 */
class LocalStaffSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->isLocal()) {
            $this->command?->warn('Skipped the test staff login: it is only made on a local installation.');

            return;
        }

        $subdomain = config('local-staff.school');
        $email = config('local-staff.email');
        $password = config('local-staff.password');

        if (blank($subdomain) || blank($email) || blank($password)) {
            $this->command?->warn(
                'Skipped the test staff login: set LOCAL_STAFF_SCHOOL, LOCAL_STAFF_EMAIL and LOCAL_STAFF_PASSWORD in .env first.'
            );

            return;
        }

        $school = School::query()->where('subdomain', $subdomain)->first();

        if ($school === null) {
            $this->command?->warn("Skipped the test staff login: there is no school at \"{$subdomain}\".");

            return;
        }

        $user = User::query()->firstOrCreate(
            ['email' => $email],
            ['name' => 'Test Staff', 'password' => $password, 'school_id' => $school->id],
        );

        if ($user->school_id !== $school->id) {
            $this->command?->warn("Skipped the test staff login: {$email} already belongs to someone else.");

            return;
        }

        setPermissionsTeamId($school->id);
        $user->assignRole(School::ADMIN_ROLE);

        $this->command?->info(
            $user->wasRecentlyCreated
                ? "Created the test staff login {$email} at {$school->name}."
                : "The test staff login {$email} already exists, so its password was left as it is."
        );
    }
}
