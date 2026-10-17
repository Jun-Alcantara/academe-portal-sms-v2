<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class SuperAdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_signed_out_visitor_is_sent_to_the_sign_in_page(): void
    {
        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_a_super_admin_sees_the_dashboard(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Admin/Schools/Index'));
    }

    public function test_the_dashboard_carries_the_signed_in_person_name(): void
    {
        $user = User::factory()->superAdmin()->create(['name' => 'Jun Alcantara']);

        $this->actingAs($user)
            ->get(route('admin.dashboard'))
            ->assertInertia(fn ($page) => $page
                ->where('auth.user.name', 'Jun Alcantara')
                ->where('auth.user.email', $user->email)
            );
    }

    public function test_the_shared_account_details_carry_nothing_but_name_and_email(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create())
            ->get(route('admin.dashboard'))
            ->assertInertia(fn ($page) => $page->has('auth.user', fn ($user) => $user
                ->hasAll(['name', 'email'])
                ->etc()
            ))
            ->assertDontSee('is_super_admin')
            ->assertDontSee('remember_token');
    }

    public function test_a_signed_in_account_that_is_not_a_super_admin_is_refused(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_the_dashboard_is_not_kept_by_the_browser(): void
    {
        $response = $this->actingAs(User::factory()->superAdmin()->create())
            ->get(route('admin.dashboard'));

        // What stops the dashboard reappearing on Back after signing out.
        $this->assertStringContainsString('no-store', $response->headers->get('cache-control'));
    }

    /**
     * The page object the front end is handed, read from the page it is
     * delivered in. Both instructions below sit on that object rather than
     * among the props, which is all `assertInertia` can see.
     *
     * @return array<string, mixed>
     */
    private function pageObject(TestResponse $response): array
    {
        preg_match(
            '#<script[^>]*data-page="[^"]*"[^>]*>(.*?)</script>#s',
            (string) $response->getContent(),
            $matches,
        );

        $this->assertNotEmpty($matches, 'No Inertia page object was delivered.');

        return json_decode($matches[1], true, flags: JSON_THROW_ON_ERROR);
    }

    public function test_the_kept_copy_of_the_dashboard_is_scrambled_over_a_secure_connection(): void
    {
        $secure = str_replace('http://', 'https://', route('admin.dashboard'));

        $page = $this->pageObject(
            $this->actingAs(User::factory()->superAdmin()->create())->get($secure)
        );

        $this->assertTrue($page['encryptHistory'] ?? false);
    }

    public function test_the_kept_copy_is_left_alone_without_a_secure_connection(): void
    {
        // Asking for it without one raises an error that stops every page
        // working, so a plain connection deliberately goes without.
        $page = $this->pageObject(
            $this->actingAs(User::factory()->superAdmin()->create())
                ->get(route('admin.dashboard'))
        );

        $this->assertFalse($page['encryptHistory'] ?? false);
    }

    public function test_signing_out_throws_away_the_pages_the_browser_kept(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create())
            ->post(route('admin.logout'));

        /*
         * Without this, Back after signing out puts the dashboard back on
         * screen: the pages are swapped in without a reload, so the browser
         * replays its own copy and never asks the server.
         *
         */
        $page = $this->pageObject($this->get(route('admin.login')));

        $this->assertTrue($page['clearHistory'] ?? false);
    }

    public function test_signing_out_returns_to_the_sign_in_page(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create())
            ->post(route('admin.logout'))
            ->assertRedirect(route('admin.login'));

        $this->assertGuest();
    }

    public function test_the_dashboard_is_closed_again_once_signed_out(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create())
            ->post(route('admin.logout'));

        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.login'));
    }
}
