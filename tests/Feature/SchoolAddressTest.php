<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Each school is reached at its own address, and the Super Admin at one of
 * its own, well away from them.
 */
class SchoolAddressTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_school_is_reached_at_its_own_address(): void
    {
        $school = School::factory()->create(['subdomain' => 'mpnhs']);

        $this->get($school->url('login'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('School/Login')
                ->where('schoolName', $school->name));
    }

    public function test_an_address_no_school_owns_is_not_found(): void
    {
        School::factory()->create(['subdomain' => 'mpnhs']);

        $this->get('http://nobody.localhost:8000/login')->assertNotFound();
    }

    /**
     * The 404 must give nothing away. A message naming the schools that do
     * exist would turn a wrong guess into a directory of every customer.
     */
    public function test_an_unknown_address_names_no_school_that_does_exist(): void
    {
        School::factory()->create(['subdomain' => 'mpnhs', 'name' => 'Mariano Ponce NHS']);

        $response = $this->get('http://nobody.localhost:8000/login')->assertNotFound();

        $this->assertStringNotContainsString('mpnhs', $response->getContent());
        $this->assertStringNotContainsString('Mariano Ponce NHS', $response->getContent());
    }

    public function test_the_bare_root_belongs_to_no_school(): void
    {
        // Nothing but the development showcase lives on the base domain, so a
        // school's screens must not answer there.
        $this->get('http://localhost:8000/setup')->assertNotFound();
    }

    public function test_the_super_admin_sign_in_is_not_on_a_school_address(): void
    {
        $school = School::factory()->create(['subdomain' => 'mpnhs']);

        // The Super Admin's sign-in sits on its own address. On a school's,
        // this path belongs to that school's staff instead.
        $this->get($school->url('login'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('School/Login'));
    }

    public function test_the_super_admin_area_is_not_reachable_on_a_school_address(): void
    {
        $school = School::factory()->create(['subdomain' => 'mpnhs']);
        $superAdmin = User::factory()->create(['is_super_admin' => true]);

        // "/" on a school's address is that school's, never the Super Admin's
        // list of every school in the system.
        $this->actingAs($superAdmin)
            ->get($school->url('/'))
            ->assertForbidden();
    }

    public function test_the_admin_address_is_not_treated_as_a_school(): void
    {
        // A school may not book "admin", so this address can never resolve to
        // one — the Super Admin's own screens answer here instead.
        $this->get(route('admin.login'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Admin/Login'));
    }

    public function test_a_school_address_carries_its_port_so_the_link_is_not_dead(): void
    {
        $school = School::factory()->create(['subdomain' => 'mpnhs']);

        // Locally everything is served on a port. A generated link that drops
        // it goes nowhere, and the invite email is built from exactly this.
        $this->assertSame('http://mpnhs.localhost:8000/login', $school->url('login'));
    }
}
