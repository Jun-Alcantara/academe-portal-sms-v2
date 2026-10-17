<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\SchoolInvite;
use App\Models\User;
use App\Tenancy\CurrentSchool;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * One shared database, and one school never reaching another's records.
 *
 * SchoolInvite is the only school-owned model this ticket creates, so it is
 * what the rules are proven against. Everything school-owned that follows
 * uses the same trait and inherits the same behaviour.
 */
class SchoolTenancyTest extends TestCase
{
    use RefreshDatabase;

    private function enter(School $school): void
    {
        app(CurrentSchool::class)->set($school);
    }

    public function test_a_query_inside_a_school_returns_only_that_schools_records(): void
    {
        $mine = School::factory()->create();
        $theirs = School::factory()->create();

        SchoolInvite::factory()->count(2)->create(['school_id' => $mine->id]);
        SchoolInvite::factory()->count(3)->create(['school_id' => $theirs->id]);

        $this->enter($mine);

        $this->assertSame(2, SchoolInvite::count());
        $this->assertTrue(SchoolInvite::get()->every(fn ($i) => $i->school_id === $mine->id));
    }

    public function test_asking_for_another_schools_record_by_its_id_finds_nothing(): void
    {
        $mine = School::factory()->create();
        $theirs = School::factory()->create();
        $invite = SchoolInvite::factory()->create(['school_id' => $theirs->id]);

        $this->enter($mine);

        // Not an error and not a refusal — simply not there, which gives away
        // nothing about whether the record exists at all.
        $this->assertNull(SchoolInvite::find($invite->id));
    }

    public function test_a_new_record_is_marked_with_the_current_school_without_being_told(): void
    {
        $school = School::factory()->create();
        $this->enter($school);

        $invite = SchoolInvite::create([
            'email' => 'someone@example.com',
            'token_hash' => 'irrelevant',
            'expires_at' => now()->addDay(),
        ]);

        // A scope that filters reads but lets writes through unmarked is the
        // quiet version of the same leak: the record becomes invisible to
        // everyone, including the school that made it.
        $this->assertSame($school->id, $invite->school_id);
        $this->assertSame(1, SchoolInvite::count());
    }

    public function test_an_explicit_school_is_not_overwritten(): void
    {
        $mine = School::factory()->create();
        $theirs = School::factory()->create();
        $this->enter($mine);

        $invite = SchoolInvite::factory()->create(['school_id' => $theirs->id]);

        $this->assertSame($theirs->id, $invite->school_id);
    }

    public function test_outside_any_school_every_record_is_visible(): void
    {
        $a = School::factory()->create();
        $b = School::factory()->create();
        SchoolInvite::factory()->create(['school_id' => $a->id]);
        SchoolInvite::factory()->create(['school_id' => $b->id]);

        // No current school: the console, a queued job, and the Super Admin's
        // own address, which is meant to see every school.
        $this->assertFalse(app(CurrentSchool::class)->isSet());
        $this->assertSame(2, SchoolInvite::count());
    }

    public function test_a_request_to_a_school_address_sets_that_school(): void
    {
        $school = School::factory()->create(['subdomain' => 'mpnhs']);
        $admin = User::factory()->create(['school_id' => $school->id]);

        $this->actingAs($admin)
            ->get($school->url('setup/school'))
            ->assertOk()
            // Shared with every screen, so a page never has to work out
            // which school it is on for itself.
            ->assertInertia(fn ($page) => $page->where('school.name', $school->name));
    }

    public function test_the_super_admin_address_belongs_to_no_school(): void
    {
        School::factory()->create(['subdomain' => 'mpnhs']);
        $superAdmin = User::factory()->create(['is_super_admin' => true]);

        $this->actingAs($superAdmin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('school', null));
    }

    public function test_the_super_admin_sees_every_school(): void
    {
        School::factory()->count(3)->create();
        $superAdmin = User::factory()->create(['is_super_admin' => true]);

        $this->actingAs($superAdmin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('schools', 3));
    }
}
