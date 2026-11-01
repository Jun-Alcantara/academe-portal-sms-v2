<?php

namespace Tests\Feature;

use App\Enums\Permission;
use App\Enums\StaffAction;
use App\Mail\StaffInvitation;
use App\Models\School;
use App\Models\SchoolInvite;
use App\Models\SchoolYear;
use App\Models\StaffEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\ManagesStaff;
use Tests\TestCase;

/**
 * Looking after staff once they are in: their roles, their details, and
 * switching their accounts off and on, within the reach the rules allow.
 */
class StaffManagementTest extends TestCase
{
    use ManagesStaff, RefreshDatabase;

    private School $school;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();

        $this->school = $this->openSchool();
        $this->admin = $this->person($this->school, [School::ADMIN_ROLE]);
    }

    private function roleIds(string ...$names): array
    {
        return array_map(fn (string $name) => $this->role($this->school, $name)->id, $names);
    }

    /**
     * @return list<string>
     */
    private function rolesOf(User $user): array
    {
        setPermissionsTeamId($this->school->id);

        return $user->fresh()->getRoleNames()->sort()->values()->all();
    }

    private function hr(): User
    {
        $this->customRole($this->school, 'HR', [Permission::ManageStaff->value, Permission::RecordPayments->value]);

        return $this->person($this->school, ['HR']);
    }

    public function test_the_staff_list_shows_roles_and_whether_each_person_is_invited_active_or_deactivated(): void
    {
        $this->person($this->school, ['Cashier'], ['name' => 'B Invited'], fn ($f) => $f->invited());
        $this->person($this->school, ['Registrar'], ['name' => 'C Gone'], fn ($f) => $f->deactivated());

        $this->actingAs($this->admin)->get($this->school->url('staff'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('School/Staff/Index')
                ->has('staff', 3)
                ->where('staff', function ($staff) {
                    $invited = collect($staff)->firstWhere('name', 'B Invited');
                    $gone = collect($staff)->firstWhere('name', 'C Gone');

                    return $invited['status'] === 'invited'
                        && $invited['roleNames'] === ['Cashier']
                        && $gone['status'] === 'deactivated'
                        && collect($staff)->firstWhere('id', $this->admin->id)['status'] === 'active';
                }));
    }

    public function test_the_staff_list_can_be_searched_by_name_or_email_in_any_word_order(): void
    {
        $this->person($this->school, ['Cashier'], ['name' => 'Juan Dela Cruz', 'email' => 'juan@school.test']);
        $this->person($this->school, ['Registrar'], ['name' => 'Maria Santos', 'email' => 'registrar@school.test']);

        $names = fn (string $search) => collect(
            $this->actingAs($this->admin)
                ->get($this->school->url('staff?search='.urlencode($search)))
                ->assertOk()
                ->inertiaProps('staff'),
        )->pluck('name')->all();

        $this->assertSame(['Juan Dela Cruz'], $names('cruz juan'));
        $this->assertSame(['Maria Santos'], $names('registrar@'));
        $this->assertSame([], $names('nobody'));
    }

    public function test_a_search_never_reaches_another_schools_staff(): void
    {
        $other = $this->openSchool('other');
        $this->person($other, [School::ADMIN_ROLE], ['name' => 'Elsewhere Person']);

        $this->actingAs($this->admin)->get($this->school->url('staff?search=Elsewhere'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('staff', 0)->where('search', 'Elsewhere'));
    }

    public function test_changing_roles_is_recorded_with_before_and_after(): void
    {
        $ana = $this->person($this->school, ['Cashier']);

        $this->actingAs($this->admin)->post($this->school->url("staff/{$ana->id}/roles"), [
            'roles' => $this->roleIds('Cashier', 'Registrar'),
        ])->assertSessionHasNoErrors();

        $this->assertSame(['Cashier', 'Registrar'], $this->rolesOf($ana));

        $event = StaffEvent::where('subject_id', $ana->id)->sole();
        $this->assertSame(StaffAction::RolesChanged, $event->action);
        $this->assertSame(['Cashier'], $event->details['from']);
        $this->assertSame(['Cashier', 'Registrar'], $event->details['to']);
    }

    public function test_several_roles_add_up(): void
    {
        $ana = $this->person($this->school, ['Cashier', 'Registrar']);

        setPermissionsTeamId($this->school->id);
        $this->assertTrue($ana->can(Permission::RecordPayments->value));
        $this->assertTrue($ana->can(Permission::EnrollStudents->value));
        $this->assertFalse($ana->can(Permission::VoidPayments->value));

        // And it is what the server goes by: the sections screen is the
        // Registrar half's, and it opens.
        $this->actingAs($ana)->get($this->school->url('sections'))->assertOk();
    }

    public function test_someone_beyond_your_reach_cannot_be_changed_even_by_a_direct_request(): void
    {
        $hr = $this->hr();
        $registrar = $this->person($this->school, ['Registrar']);

        foreach ([$this->admin, $registrar] as $target) {
            $this->actingAs($hr)->post($this->school->url("staff/{$target->id}/roles"), [
                'roles' => $this->roleIds('Teacher'),
            ])->assertForbidden();

            $this->actingAs($hr)->post($this->school->url("staff/{$target->id}"), [
                'name' => 'Renamed',
            ])->assertForbidden();
        }

        $this->assertSame([School::ADMIN_ROLE], $this->rolesOf($this->admin));
        $this->assertSame(['Registrar'], $this->rolesOf($registrar));
    }

    public function test_taking_a_role_away_is_held_to_the_same_rule_as_giving_it(): void
    {
        $hr = $this->hr();
        $this->customRole($this->school, 'Collector', [Permission::RecordPayments->value]);
        $ana = $this->person($this->school, ['Collector']);

        $this->actingAs($hr)->post($this->school->url("staff/{$ana->id}/roles"), [
            'roles' => $this->roleIds('Teacher'),
        ])->assertSessionHasNoErrors();

        $this->assertSame(['Teacher'], $this->rolesOf($ana));
    }

    public function test_the_last_school_admin_who_can_sign_in_keeps_the_role(): void
    {
        $this->actingAs($this->admin)->post($this->school->url("staff/{$this->admin->id}/roles"), [
            'roles' => $this->roleIds('Registrar'),
        ])->assertSessionHasErrors('roles');

        $this->assertSame([School::ADMIN_ROLE], $this->rolesOf($this->admin));

        // With a second School Admin who can sign in, it can be handed over.
        $this->person($this->school, [School::ADMIN_ROLE]);

        $this->actingAs($this->admin->fresh())->post($this->school->url("staff/{$this->admin->id}/roles"), [
            'roles' => $this->roleIds('Registrar'),
        ])->assertSessionHasNoErrors();

        $this->assertSame(['Registrar'], $this->rolesOf($this->admin));
    }

    public function test_a_deactivated_account_cannot_sign_in(): void
    {
        $ana = $this->person($this->school, ['Cashier'], ['email' => 'ana@example.com', 'password' => 'a-strong-password']);

        $this->actingAs($this->admin)->post($this->school->url("staff/{$ana->id}/deactivate"))
            ->assertSessionHasNoErrors();

        auth()->logout();

        $this->post($this->school->url('login'), ['email' => 'ana@example.com', 'password' => 'a-strong-password'])
            ->assertSessionHasErrors('credentials');

        $this->assertGuest();
        $this->assertTrue(StaffEvent::where('subject_id', $ana->id)->where('action', StaffAction::Deactivated)->exists());
    }

    public function test_someone_already_signed_in_is_turned_away_on_their_next_click(): void
    {
        $ana = $this->person($this->school, ['Registrar']);

        $this->actingAs($ana)->get($this->school->url('sections'))->assertOk();

        $ana->update(['deactivated_at' => now()]);

        $this->actingAs($ana)->get($this->school->url('sections'))->assertRedirect($this->school->url('login'));
        $this->assertGuest();
    }

    public function test_a_reactivated_account_signs_in_again_with_its_old_password(): void
    {
        $ana = $this->person($this->school, ['Cashier'], ['email' => 'ana@example.com', 'password' => 'a-strong-password'], fn ($f) => $f->deactivated());

        $this->actingAs($this->admin)->post($this->school->url("staff/{$ana->id}/reactivate"))
            ->assertSessionHasNoErrors();

        auth()->logout();

        $this->post($this->school->url('login'), ['email' => 'ana@example.com', 'password' => 'a-strong-password'])
            ->assertRedirect($this->school->url());

        $this->assertAuthenticatedAs($ana->fresh());
    }

    public function test_deactivating_someone_invited_kills_their_link(): void
    {
        $ana = $this->person($this->school, ['Cashier'], [], fn ($f) => $f->invited());
        [, $token] = SchoolInvite::issueForStaff($ana);

        $this->actingAs($this->admin)->post($this->school->url("staff/{$ana->id}/deactivate"));
        auth()->logout();

        $this->post($this->school->url("invite/{$token}"), [
            'name' => 'Ana',
            'password' => 'a-strong-password',
            'password_confirmation' => 'a-strong-password',
        ])->assertStatus(410);
    }

    public function test_nobody_can_deactivate_themselves(): void
    {
        $this->person($this->school, [School::ADMIN_ROLE]);

        $this->actingAs($this->admin)->post($this->school->url("staff/{$this->admin->id}/deactivate"))
            ->assertForbidden();

        $this->assertFalse($this->admin->fresh()->isDeactivated());
    }

    public function test_only_a_school_admin_deactivates_a_school_admin_or_someone_who_manages_staff(): void
    {
        $hr = $this->hr();
        $otherHr = $this->person($this->school, ['HR']);

        $this->actingAs($hr)->post($this->school->url("staff/{$this->admin->id}/deactivate"))->assertForbidden();
        $this->actingAs($hr)->post($this->school->url("staff/{$otherHr->id}/deactivate"))->assertForbidden();

        $this->actingAs($this->admin)->post($this->school->url("staff/{$otherHr->id}/deactivate"))
            ->assertSessionHasNoErrors();
        $this->assertTrue($otherHr->fresh()->isDeactivated());
    }

    public function test_someone_with_manage_staff_can_deactivate_someone_within_reach(): void
    {
        $hr = $this->hr();
        $this->customRole($this->school, 'Collector', [Permission::RecordPayments->value]);
        $ana = $this->person($this->school, ['Collector']);

        $this->actingAs($hr)->post($this->school->url("staff/{$ana->id}/deactivate"))->assertSessionHasNoErrors();

        $this->assertTrue($ana->fresh()->isDeactivated());
    }

    public function test_the_name_can_always_be_changed_and_is_recorded(): void
    {
        $ana = $this->person($this->school, ['Cashier'], ['name' => 'Ana Reys']);

        $this->actingAs($this->admin)->post($this->school->url("staff/{$ana->id}"), [
            'name' => 'Ana Reyes',
            'email' => $ana->email,
        ])->assertSessionHasNoErrors();

        $this->assertSame('Ana Reyes', $ana->fresh()->name);

        $event = StaffEvent::where('subject_id', $ana->id)->sole();
        $this->assertSame(['from' => 'Ana Reys', 'to' => 'Ana Reyes'], $event->details['changes']['name']);
    }

    public function test_the_email_can_be_changed_before_joining_and_a_new_link_goes_to_it(): void
    {
        $ana = $this->person($this->school, ['Cashier'], ['email' => 'ana@exmaple.com'], fn ($f) => $f->invited());
        [, $oldToken] = SchoolInvite::issueForStaff($ana);

        $this->actingAs($this->admin)->post($this->school->url("staff/{$ana->id}"), [
            'name' => $ana->name,
            'email' => 'ana@example.com',
        ])->assertSessionHasNoErrors();

        $this->assertSame('ana@example.com', $ana->fresh()->email);
        Mail::assertSent(StaffInvitation::class, fn ($mail) => $mail->hasTo('ana@example.com'));

        auth()->logout();
        $this->get($this->school->url("invite/{$oldToken}"))->assertInertia(fn ($page) => $page->where('valid', false));
    }

    public function test_the_email_cannot_be_changed_once_they_have_joined(): void
    {
        $ana = $this->person($this->school, ['Cashier'], ['email' => 'ana@example.com']);

        $this->actingAs($this->admin)->post($this->school->url("staff/{$ana->id}"), [
            'name' => $ana->name,
            'email' => 'someone-else@example.com',
        ])->assertSessionHasErrors('email');

        $this->assertSame('ana@example.com', $ana->fresh()->email);
    }

    public function test_resending_sends_a_new_link_and_records_it(): void
    {
        $ana = $this->person($this->school, ['Cashier'], [], fn ($f) => $f->invited());

        $this->actingAs($this->admin)->post($this->school->url("staff/{$ana->id}/resend"))->assertSessionHasNoErrors();

        Mail::assertSent(StaffInvitation::class, fn ($mail) => $mail->hasTo($ana->email));
        $this->assertTrue(StaffEvent::where('subject_id', $ana->id)->where('action', StaffAction::InviteResent)->exists());

        // Someone who has joined has no invite to resend.
        $ben = $this->person($this->school, ['Cashier']);
        $this->actingAs($this->admin)->post($this->school->url("staff/{$ben->id}/resend"))->assertStatus(409);
    }

    public function test_nothing_deletes_a_staff_member(): void
    {
        $this->assertFalse(collect(Route::getRoutes())->contains(
            fn ($route) => str_starts_with($route->uri(), 'staff') && in_array('DELETE', $route->methods()),
        ));
        $this->assertFalse(collect(Route::getRoutes()->getRoutesByName())->keys()->contains('school.staff.destroy'));
    }

    public function test_the_page_shows_the_history_with_who_did_what(): void
    {
        $ana = $this->person($this->school, ['Cashier']);
        StaffEvent::record($ana, StaffAction::Deactivated, $this->admin);

        $this->actingAs($this->admin)->get($this->school->url("staff/{$ana->id}"))
            ->assertInertia(fn ($page) => $page
                ->component('School/Staff/Show')
                ->where('history.0.action', 'Deactivated')
                ->where('history.0.actor', $this->admin->name));
    }

    public function test_no_password_is_ever_sent_to_a_screen(): void
    {
        $ana = $this->person($this->school, ['Cashier']);

        foreach (['staff', "staff/{$ana->id}"] as $path) {
            $body = $this->actingAs($this->admin)->get($this->school->url($path))->getContent();

            $this->assertStringNotContainsString($ana->getAuthPassword(), $body);
            $this->assertStringNotContainsString('"password"', $body);
        }
    }

    public function test_another_schools_staff_member_is_not_found(): void
    {
        $other = $this->openSchool('other');
        $theirs = $this->person($other, ['Cashier']);

        $this->actingAs($this->admin)->get($this->school->url("staff/{$theirs->id}"))->assertNotFound();
        $this->actingAs($this->admin)->post($this->school->url("staff/{$theirs->id}/deactivate"))->assertNotFound();
    }

    public function test_the_menu_offers_only_what_each_person_can_open(): void
    {
        $keys = fn (User $user) => collect(
            $this->actingAs($user)->get($this->school->url())->inertiaProps('school.menu')
        )->pluck('key')->all();

        $this->assertSame(
            [
                'dashboard', 'school_years', 'grade_levels', 'sections',
                'fees.items', 'fees.plans', 'fees.schedule', 'fees.discounts',
                'applicants', 'admission.settings', 'students',
                'payments.collect', 'payments.charges', 'payments.bulk_charges', 'payments',
                'staff', 'roles',
                'settings.payment', 'settings.payment_categories',
            ],
            $keys($this->admin),
        );
        $this->assertSame(
            ['dashboard', 'payments.collect', 'payments.charges', 'payments.bulk_charges', 'payments'],
            $keys($this->person($this->school, ['Cashier'])),
        );
        $this->assertSame(['dashboard', 'grade_levels', 'sections', 'applicants', 'students'], $keys($this->person($this->school, ['Registrar'])));
        $this->assertSame(['dashboard', 'payments.collect', 'staff'], $keys($this->hr()));
    }

    public function test_demoting_yourself_out_of_manage_staff_lands_on_the_dashboard(): void
    {
        $this->person($this->school, [School::ADMIN_ROLE]);

        $this->actingAs($this->admin)
            ->from($this->school->url("staff/{$this->admin->id}"))
            ->post($this->school->url("staff/{$this->admin->id}/roles"), ['roles' => $this->roleIds('Teacher')])
            ->assertRedirect($this->school->url())
            ->assertSessionHas('status');

        $this->assertSame(['Teacher'], $this->rolesOf($this->admin));
    }

    public function test_opening_a_page_you_no_longer_have_access_to_lands_on_the_dashboard_with_a_note(): void
    {
        $cashier = $this->person($this->school, ['Cashier']);

        $this->actingAs($cashier)->get($this->school->url("staff/{$cashier->id}"))
            ->assertRedirect($this->school->url())
            ->assertSessionHas('warning');

        $this->actingAs($cashier)->get($this->school->url())
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('flash.warning', fn ($warning) => str_contains($warning, 'do not have access')));
    }

    public function test_the_sections_screen_is_refused_without_its_permission(): void
    {
        $cashier = $this->person($this->school, ['Cashier']);
        $runningYear = SchoolYear::factory()->active()->create(['school_id' => $this->school->id]);

        $this->actingAs($cashier)->get($this->school->url('sections'))->assertRedirect($this->school->url());
        $this->actingAs($cashier)->post($this->school->url("sections/{$runningYear->id}"), ['sections' => []])->assertForbidden();
    }

    public function test_school_admin_holds_every_permission_including_ones_added_later(): void
    {
        setPermissionsTeamId($this->school->id);

        foreach (Permission::cases() as $permission) {
            $this->assertTrue(Gate::forUser($this->admin)->allows($permission->value));
        }
    }
}
