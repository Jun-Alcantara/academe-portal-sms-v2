<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class SuperAdminLoginTest extends TestCase
{
    use RefreshDatabase;

    private function superAdmin(array $attributes = []): User
    {
        return User::factory()->superAdmin()->create([
            'email' => 'super@example.test',
            'password' => 'correct-horse',
            ...$attributes,
        ]);
    }

    public function test_the_sign_in_page_is_reachable_while_signed_out(): void
    {
        $this->get(route('admin.login'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Admin/Login'));
    }

    public function test_someone_already_signed_in_is_sent_to_the_dashboard(): void
    {
        $this->actingAs($this->superAdmin())
            ->get(route('admin.login'))
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_correct_credentials_sign_the_super_admin_in(): void
    {
        $user = $this->superAdmin();

        $this->post(route('admin.login.store'), [
            'email' => 'super@example.test',
            'password' => 'correct-horse',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_a_wrong_password_is_refused_without_saying_the_email_was_right(): void
    {
        $this->superAdmin();

        $response = $this->post(route('admin.login.store'), [
            'email' => 'super@example.test',
            'password' => 'wrong',
        ]);

        $response->assertSessionHasErrors('credentials');
        $response->assertSessionDoesntHaveErrors(['email', 'password']);
        $this->assertGuest();

        $this->assertSame(
            __('auth.failed'),
            session('errors')->first('credentials'),
            'The refusal should be the same wording whatever was wrong.'
        );
    }

    public function test_an_unknown_email_is_refused_with_the_very_same_message(): void
    {
        $this->superAdmin();

        $this->post(route('admin.login.store'), [
            'email' => 'nobody@example.test',
            'password' => 'correct-horse',
        ])->assertSessionHasErrors(['credentials' => __('auth.failed')]);

        $this->assertGuest();
    }

    public function test_an_account_that_is_not_a_super_admin_cannot_sign_in_here(): void
    {
        User::factory()->create([
            'email' => 'teacher@example.test',
            'password' => 'correct-horse',
        ]);

        $this->post(route('admin.login.store'), [
            'email' => 'teacher@example.test',
            'password' => 'correct-horse',
        ])->assertSessionHasErrors(['credentials' => __('auth.failed')]);

        // Never signed in and signed out again, so no session is opened at all.
        $this->assertGuest();
    }

    public function test_a_missing_email_is_refused_without_mentioning_the_password(): void
    {
        $response = $this->post(route('admin.login.store'), [
            'email' => '',
            'password' => 'correct-horse',
        ]);

        $response->assertSessionHasErrors('email');
        $response->assertSessionDoesntHaveErrors('password');
    }

    public function test_a_missing_password_is_refused(): void
    {
        $this->post(route('admin.login.store'), [
            'email' => 'super@example.test',
            'password' => '',
        ])->assertSessionHasErrors('password');
    }

    public function test_ticking_keep_me_signed_in_sets_the_remember_cookie(): void
    {
        $user = $this->superAdmin();

        $this->post(route('admin.login.store'), [
            'email' => 'super@example.test',
            'password' => 'correct-horse',
            'remember' => true,
        ])->assertCookie(Auth::getRecallerName());

        $this->assertAuthenticatedAs($user);
    }

    public function test_leaving_keep_me_signed_in_alone_sets_no_remember_cookie(): void
    {
        $this->superAdmin();

        $this->post(route('admin.login.store'), [
            'email' => 'super@example.test',
            'password' => 'correct-horse',
        ])->assertCookieMissing(Auth::getRecallerName());
    }

    public function test_the_sixth_wrong_attempt_in_a_row_is_locked_out(): void
    {
        $this->superAdmin();

        foreach (range(1, 5) as $attempt) {
            $this->post(route('admin.login.store'), [
                'email' => 'super@example.test',
                'password' => 'wrong',
            ])->assertSessionHasErrors(['credentials' => __('auth.failed')]);
        }

        $this->post(route('admin.login.store'), [
            'email' => 'super@example.test',
            'password' => 'wrong',
        ])->assertSessionHasErrorsIn('default', 'credentials');

        $this->assertStringContainsString(
            'Too many login attempts',
            session('errors')->first('credentials'),
        );
    }

    public function test_the_right_password_after_a_few_wrong_ones_still_works(): void
    {
        $user = $this->superAdmin();

        foreach (range(1, 2) as $attempt) {
            $this->post(route('admin.login.store'), [
                'email' => 'super@example.test',
                'password' => 'wrong',
            ]);
        }

        $this->post(route('admin.login.store'), [
            'email' => 'super@example.test',
            'password' => 'correct-horse',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_signing_in_clears_the_count_of_wrong_attempts(): void
    {
        $this->superAdmin();

        $this->post(route('admin.login.store'), [
            'email' => 'super@example.test',
            'password' => 'wrong',
        ]);

        $this->post(route('admin.login.store'), [
            'email' => 'super@example.test',
            'password' => 'correct-horse',
        ]);

        $this->assertSame(0, RateLimiter::attempts('super@example.test|127.0.0.1'));
    }
}
