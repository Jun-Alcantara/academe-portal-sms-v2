<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\SuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SuperAdminSeederTest extends TestCase
{
    use RefreshDatabase;

    private function configure(?string $email, ?string $password, string $name = 'Super Admin'): void
    {
        config([
            'super-admin.name' => $name,
            'super-admin.email' => $email,
            'super-admin.password' => $password,
        ]);
    }

    public function test_it_creates_the_first_super_admin_from_the_settings(): void
    {
        $this->configure('boss@example.test', 'a-real-password', 'Jun Alcantara');

        $this->seed(SuperAdminSeeder::class);

        $user = User::firstWhere('email', 'boss@example.test');

        $this->assertNotNull($user);
        $this->assertSame('Jun Alcantara', $user->name);
        $this->assertTrue($user->isSuperAdmin());
        $this->assertTrue(Hash::check('a-real-password', $user->password));
    }

    public function test_the_created_account_can_sign_in(): void
    {
        $this->configure('boss@example.test', 'a-real-password');

        $this->seed(SuperAdminSeeder::class);

        $this->post(route('admin.login.store'), [
            'email' => 'boss@example.test',
            'password' => 'a-real-password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticated();
    }

    public function test_running_it_again_neither_fails_nor_duplicates(): void
    {
        $this->configure('boss@example.test', 'a-real-password');

        $this->seed(SuperAdminSeeder::class);
        $this->seed(SuperAdminSeeder::class);

        $this->assertSame(1, User::where('email', 'boss@example.test')->count());
    }

    public function test_running_it_again_does_not_reset_a_changed_password(): void
    {
        $this->configure('boss@example.test', 'the-seeded-password');
        $this->seed(SuperAdminSeeder::class);

        User::firstWhere('email', 'boss@example.test')
            ->forceFill(['password' => 'chosen-later'])
            ->save();

        $this->seed(SuperAdminSeeder::class);

        $this->assertTrue(
            Hash::check('chosen-later', User::firstWhere('email', 'boss@example.test')->password),
            'Re-seeding must not put the starting password back.'
        );
    }

    public function test_it_does_nothing_when_the_settings_are_empty(): void
    {
        $this->configure(null, null);

        $this->seed(SuperAdminSeeder::class);

        $this->assertSame(0, User::count());
    }

    public function test_it_does_nothing_when_only_the_email_is_set(): void
    {
        $this->configure('boss@example.test', null);

        $this->seed(SuperAdminSeeder::class);

        $this->assertSame(0, User::count());
    }
}
