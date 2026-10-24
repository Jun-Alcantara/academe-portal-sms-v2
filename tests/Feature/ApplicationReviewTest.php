<?php

namespace Tests\Feature;

use App\Admission\StudentNumbers;
use App\Enums\ApplicationStatus;
use App\Mail\ApplicationApproved;
use App\Mail\ApplicationDeclined;
use App\Models\Application;
use App\Models\PaymentPlan;
use App\Models\School;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\SetsUpAdmission;
use Tests\Concerns\SetsUpSchools;
use Tests\TestCase;

/**
 * Reviewing an application: reading it, approving or declining it once,
 * and what approving makes: the student, their number, and the guardian's
 * account or link.
 *
 * Refusals are sent straight at the server, so what is proven is the
 * server's rule and not the page's.
 */
class ApplicationReviewTest extends TestCase
{
    use RefreshDatabase, SetsUpAdmission, SetsUpSchools;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
    }

    /**
     * A school taking applications, with a registrar. Every school starts
     * at the same address, so a test with two names the first one too.
     *
     * @return array{0: School, 1: SchoolYear, 2: PaymentPlan, 3: User}
     */
    private function openSchool(string $subdomain = 'mpnhs', string $prefix = 'SJ'): array
    {
        [$school, $admin] = $this->admissionSchool();
        $school->update(['subdomain' => $subdomain, 'prefix' => $prefix]);
        $year = $this->runningYear($school);
        $cash = $this->completeYear($school, $year);
        $this->openAdmission($school, $year);

        return [$school->fresh(), $year, $cash, $this->staffWith($school, 'Registrar')];
    }

    /**
     * An application sent through the public form, as a parent sends it.
     *
     * @param  array<string, mixed>  $answers
     */
    private function submitted(School $school, SchoolYear $year, PaymentPlan $plan, array $answers = []): Application
    {
        auth()->logout();

        $this->post($school->url('online-admission'), $this->application($school, $year, $plan, $answers))
            ->assertRedirect();

        return $this->within($school, fn () => Application::query()->latest('id')->firstOrFail());
    }

    private function approve(User $staff, School $school, Application $application): TestResponse
    {
        return $this->actingAs($staff)->post($school->url("applicants/{$application->id}/approve"));
    }

    private function decline(User $staff, School $school, Application $application, string $reason = 'Grade 7 is full this year.'): TestResponse
    {
        return $this->actingAs($staff)->post($school->url("applicants/{$application->id}/decline"), ['reason' => $reason]);
    }

    private function studentOf(School $school, Application $application): ?Student
    {
        return $this->within($school, fn () => Student::query()->where('application_id', $application->id)->first());
    }

    private function inviteTokenSentTo(string $email): ?string
    {
        $token = null;

        Mail::assertSent(ApplicationApproved::class, function (ApplicationApproved $mail) use ($email, &$token) {
            $token = $mail->inviteToken;

            return $mail->hasTo($email);
        });

        return $token;
    }

    public function test_staff_who_review_applicants_open_an_application_and_see_every_answer_grouped_as_on_the_form(): void
    {
        [$school, $year, $cash, $registrar] = $this->openSchool();
        $application = $this->submitted($school, $year, $cash, ['nickname' => 'Jun']);

        $page = $this->actingAs($registrar)->get($school->url("applicants/{$application->id}"))
            ->assertOk()
            ->inertiaProps();

        $this->assertSame('Juan Santos', $page['application']['studentName']);

        $groups = collect($page['groups'])->keyBy('label');
        $student = collect($groups['Student Information']['answers'])->keyBy('key');
        $guardian = collect($groups['Guardian Information']['answers'])->keyBy('key');

        $this->assertSame('Juan', $student['fn']['value']);
        $this->assertSame('Jun', $student['nickname']['value']);
        $this->assertSame('May 17, 2014', $student['birthdate']['value']);
        $this->assertSame('maria.santos@example.com', $guardian['guardian_email']['value']);

        // The form's order: guardian before student, as the default form has it.
        $labels = array_column($page['groups'], 'label');
        $this->assertLessThan(array_search('Student Information', $labels), array_search('Guardian Information', $labels));

        // The list links to it.
        $this->assertSame(
            $school->url("applicants/{$application->id}"),
            $this->get($school->url('applicants'))->inertiaProps('applications.0.url'),
        );
    }

    public function test_approving_makes_a_student_numbered_from_0001_counting_up_within_the_year(): void
    {
        [$school, $year, $cash, $registrar] = $this->openSchool();
        $first = $this->submitted($school, $year, $cash);
        $second = $this->submitted($school, $year, $cash, ['fn' => 'Ana', 'guardian_email' => 'ana.parent@example.com']);

        $this->approve($registrar, $school, $first)->assertRedirect($school->url("applicants/{$first->id}"));
        $this->approve($registrar, $school, $second);

        $startYear = $year->startYear();
        $this->assertSame("SJ-{$startYear}-0001", $this->studentOf($school, $first)->student_number);
        $this->assertSame("SJ-{$startYear}-0002", $this->studentOf($school, $second)->student_number);

        $student = $this->studentOf($school, $first);
        $this->assertSame(['Juan', 'Santos'], [$student->first_name, $student->last_name]);
        $this->assertSame($school->id, $student->school_id);
        $this->assertSame(ApplicationStatus::Approved, $first->fresh()->status);
    }

    public function test_the_counter_starts_again_at_0001_in_the_next_school_year(): void
    {
        [$school, $year, $cash, $registrar] = $this->openSchool();
        $this->approve($registrar, $school, $this->submitted($school, $year, $cash));

        $next = $this->upcomingYear($school);
        $plan = $this->completeYear($school, $next, 'Cash next year');
        $this->openAdmission($school, $next);
        $application = $this->submitted($school, $next, $plan, ['fn' => 'Ana', 'guardian_email' => 'ana.parent@example.com']);

        $this->approve($registrar, $school, $application);

        $this->assertSame('SJ-2027-0001', $this->studentOf($school, $application)->student_number);
    }

    public function test_a_number_staff_typed_by_hand_is_stepped_over_by_the_counter(): void
    {
        [$school, $year, $cash, $registrar] = $this->openSchool();
        $first = $this->submitted($school, $year, $cash);
        $this->approve($registrar, $school, $first);

        $startYear = $year->startYear();
        $this->actingAs($registrar)->post($school->url('students/'.$this->studentOf($school, $first)->id.'/number'), [
            'student_number' => "SJ-{$startYear}-0002",
        ])->assertSessionHasNoErrors();

        $second = $this->submitted($school, $year, $cash, ['fn' => 'Ana', 'guardian_email' => 'ana.parent@example.com']);
        $this->approve($registrar, $school, $second);

        $this->assertSame("SJ-{$startYear}-0003", $this->studentOf($school, $second)->student_number);
    }

    public function test_approval_is_refused_once_the_year_has_used_all_9999_numbers(): void
    {
        [$school, $year, $cash, $registrar] = $this->openSchool();
        $this->within($school, fn () => Student::factory()->create([
            'school_year_id' => $year->id,
            'number_sequence' => Student::MAX_SEQUENCE,
        ]));
        $application = $this->submitted($school, $year, $cash);

        $this->approve($registrar, $school, $application)->assertSessionHasErrors(['decision' => StudentNumbers::RAN_OUT]);

        $this->assertNull($this->studentOf($school, $application));
        $this->assertSame(ApplicationStatus::Submitted, $application->fresh()->status);
        Mail::assertNotSent(ApplicationApproved::class);
    }

    public function test_a_new_guardian_gets_an_account_with_no_school_and_no_password_and_an_invite_that_works(): void
    {
        [$school, $year, $cash, $registrar] = $this->openSchool();
        $application = $this->submitted($school, $year, $cash, ['guardian_relationship_to_student' => 'Mother']);

        $this->approve($registrar, $school, $application);

        $guardian = User::query()->where('email', 'maria.santos@example.com')->sole();
        $this->assertNull($guardian->school_id);
        $this->assertNull($guardian->password);
        $this->assertSame('Maria Santos', $guardian->name);
        $this->assertSame('Mother', $this->studentOf($school, $application)->guardians()->sole()->pivot->relationship);

        $token = $this->inviteTokenSentTo('maria.santos@example.com');
        $this->assertNotNull($token);

        auth()->logout();
        $invite = $this->get($school->url("invite/{$token}"))->assertOk()->inertiaProps();
        $this->assertTrue($invite['valid']);
        $this->assertTrue($invite['guardian']);
        $this->assertSame('Maria Santos', $invite['name']);

        $this->post($school->url("invite/{$token}"), [
            'name' => 'Maria Clara Santos',
            'password' => 'a-strong-password',
            'password_confirmation' => 'a-strong-password',
        ])->assertRedirect($school->url('invite-accepted'));

        // Set, and theirs alone; not signed in to the school's staff screens.
        $this->assertGuest();
        $guardian->refresh();
        $this->assertTrue(Hash::check('a-strong-password', $guardian->password));
        $this->assertSame('Maria Clara Santos', $guardian->name);

        // The link is spent.
        $this->assertFalse($this->get($school->url("invite/{$token}"))->inertiaProps('valid'));
    }

    public function test_no_password_is_ever_put_in_the_approval_email(): void
    {
        [$school, $year, $cash, $registrar] = $this->openSchool();
        $application = $this->submitted($school, $year, $cash);

        $this->approve($registrar, $school, $application);

        Mail::assertSent(ApplicationApproved::class, function (ApplicationApproved $mail) use ($school) {
            $html = $mail->render();

            $this->assertStringContainsString($school->url("invite/{$mail->inviteToken}"), $html);
            $this->assertStringNotContainsStringIgnoringCase('password:', $html);
            $this->assertStringNotContainsString('maria.santos@example.com</', $html);

            return true;
        });

        $this->assertNull(User::query()->where('email', 'maria.santos@example.com')->value('password'));
    }

    public function test_a_guardian_who_already_has_an_account_is_linked_to_it_and_told_a_child_was_added(): void
    {
        [$school, $year, $cash, $registrar] = $this->openSchool();
        $existing = User::factory()->create(['email' => 'maria.santos@example.com', 'school_id' => null, 'name' => 'Maria Santos']);
        $application = $this->submitted($school, $year, $cash, ['guardian_email' => 'Maria.Santos@example.com']);

        $this->approve($registrar, $school, $application);

        $this->assertSame(1, User::query()->whereRaw('lower(email) = ?', ['maria.santos@example.com'])->count());
        $this->assertTrue($this->studentOf($school, $application)->guardians()->sole()->is($existing));
        $this->assertNull($this->inviteTokenSentTo('Maria.Santos@example.com'));

        Mail::assertSent(ApplicationApproved::class, fn (ApplicationApproved $mail) => str_contains($mail->render(), 'has been added to your Academe Portal account'));
    }

    public function test_a_guardian_whose_earlier_invite_went_unused_gets_a_fresh_one_with_the_next_child(): void
    {
        [$school, $year, $cash, $registrar] = $this->openSchool();
        $this->approve($registrar, $school, $this->submitted($school, $year, $cash));
        $sibling = $this->submitted($school, $year, $cash, ['fn' => 'Ana', 'birthdate' => '2016-02-01']);

        Mail::fake();
        $this->approve($registrar, $school, $sibling);

        $guardian = User::query()->where('email', 'maria.santos@example.com')->sole();
        $this->assertCount(2, $guardian->children()->withoutGlobalScopes()->get());
        $this->assertNotNull($this->inviteTokenSentTo('maria.santos@example.com'));
    }

    public function test_declining_needs_a_reason_and_the_guardian_is_emailed_it(): void
    {
        [$school, $year, $cash, $registrar] = $this->openSchool();
        $application = $this->submitted($school, $year, $cash);

        $this->decline($registrar, $school, $application, '   ')->assertSessionHasErrors('reason');
        $this->assertSame(ApplicationStatus::Submitted, $application->fresh()->status);

        $this->decline($registrar, $school, $application, 'Grade 7 is full this year.')->assertSessionHasNoErrors();

        $application->refresh();
        $this->assertSame(ApplicationStatus::Declined, $application->status);
        $this->assertNull($this->studentOf($school, $application));

        Mail::assertSent(ApplicationDeclined::class, fn (ApplicationDeclined $mail) => $mail->hasTo('maria.santos@example.com')
            && str_contains($mail->render(), 'Grade 7 is full this year.'));
    }

    public function test_a_decided_application_cannot_be_decided_again_and_shows_who_decided_when_and_why(): void
    {
        [$school, $year, $cash, $registrar] = $this->openSchool();
        $application = $this->submitted($school, $year, $cash);
        $this->decline($registrar, $school, $application, 'Incomplete documents.');

        $this->approve($registrar, $school, $application)->assertSessionHasErrors('decision');
        $this->decline($registrar, $school, $application, 'Again.')->assertSessionHasErrors('decision');

        $page = $this->get($school->url("applicants/{$application->id}"))->inertiaProps();

        $this->assertSame('declined', $page['decision']['status']);
        $this->assertSame($registrar->name, $page['decision']['by']);
        $this->assertSame('Incomplete documents.', $page['decision']['reason']);
        $this->assertNotNull($page['decision']['on']);
        $this->assertFalse($page['can']['decide']);
    }

    public function test_approving_the_same_application_twice_gives_one_student(): void
    {
        [$school, $year, $cash, $registrar] = $this->openSchool();
        $application = $this->submitted($school, $year, $cash);
        $colleague = $this->staffWith($school, 'Registrar');

        $this->approve($registrar, $school, $application)->assertSessionHasNoErrors();
        $this->approve($colleague, $school, $application)->assertSessionHasErrors(['decision' => 'Someone has already approved this application.']);

        $this->assertSame(1, $this->within($school, fn () => Student::query()->count()));
        $this->assertSame(1, User::query()->where('email', 'maria.santos@example.com')->count());
        Mail::assertSentCount(2); // the receipt, and one approval
    }

    public function test_staff_with_edit_student_numbers_can_change_one_but_never_to_a_number_already_used(): void
    {
        [$school, $year, $cash, $registrar] = $this->openSchool();
        $first = $this->submitted($school, $year, $cash);
        $second = $this->submitted($school, $year, $cash, ['fn' => 'Ana', 'guardian_email' => 'ana.parent@example.com']);
        $this->approve($registrar, $school, $first);
        $this->approve($registrar, $school, $second);
        $student = $this->studentOf($school, $first);
        $taken = $this->studentOf($school, $second)->student_number;

        $this->actingAs($registrar)->post($school->url("students/{$student->id}/number"), ['student_number' => $taken])
            ->assertSessionHasErrors(['student_number' => 'Another student at your school already has this number.']);

        $this->actingAs($registrar)->post($school->url("students/{$student->id}/number"), ['student_number' => ' SJ-OLD-17 '])
            ->assertSessionHasNoErrors();
        $this->assertSame('SJ-OLD-17', $student->fresh()->student_number);

        // Staff without the permission are refused, even sent straight at the server.
        $cashier = $this->staffWith($school, 'Cashier');
        $this->actingAs($cashier)->post($school->url("students/{$student->id}/number"), ['student_number' => 'X-1'])
            ->assertForbidden();
        $this->assertSame('SJ-OLD-17', $student->fresh()->student_number);
    }

    public function test_the_same_number_may_be_used_at_another_school(): void
    {
        [$school, $year, $cash, $registrar] = $this->openSchool('first');
        $this->approve($registrar, $school, $mine = $this->submitted($school, $year, $cash));

        [$other, $otherYear, $otherCash, $otherRegistrar] = $this->openSchool('other', 'SJ');
        $theirs = $this->submitted($other, $otherYear, $otherCash, ['guardian_email' => 'other.parent@example.com']);
        $this->approve($otherRegistrar, $other, $theirs)->assertSessionHasNoErrors();

        $this->assertSame(
            $this->studentOf($school, $mine)->student_number,
            $this->studentOf($other, $theirs)->student_number,
        );
    }

    public function test_staff_without_review_applicants_cannot_open_approve_or_decline(): void
    {
        [$school, $year, $cash] = $this->openSchool();
        $application = $this->submitted($school, $year, $cash);
        $cashier = $this->staffWith($school, 'Cashier');

        $this->actingAs($cashier)->get($school->url("applicants/{$application->id}"))
            ->assertRedirect($school->url());
        $this->approve($cashier, $school, $application)->assertForbidden();
        $this->decline($cashier, $school, $application)->assertForbidden();

        $this->assertSame(ApplicationStatus::Submitted, $application->fresh()->status);
        $this->assertNull($this->studentOf($school, $application));
    }

    public function test_staff_never_see_or_decide_on_another_schools_application(): void
    {
        [$school, , , $registrar] = $this->openSchool('first');
        [$other, $otherYear, $otherCash] = $this->openSchool('other', 'OT');
        $theirs = $this->submitted($other, $otherYear, $otherCash);

        $this->actingAs($registrar)->get($school->url("applicants/{$theirs->id}"))->assertNotFound();
        $this->approve($registrar, $school, $theirs)->assertNotFound();
        $this->decline($registrar, $school, $theirs)->assertNotFound();

        $this->assertSame(ApplicationStatus::Submitted, $theirs->fresh()->status);
    }

    public function test_a_school_sees_only_a_guardians_name_and_contact_never_their_other_children_or_schools(): void
    {
        [$school, $year, $cash, $registrar] = $this->openSchool('first');
        [$other, $otherYear, $otherCash, $otherRegistrar] = $this->openSchool('other', 'OT');

        $this->approve($otherRegistrar, $other, $this->submitted($other, $otherYear, $otherCash, ['fn' => 'Pedro']));
        $mine = $this->submitted($school, $year, $cash);
        $this->approve($registrar, $school, $mine);

        $guardian = User::query()->where('email', 'maria.santos@example.com')->sole();
        $this->assertCount(2, $guardian->children()->withoutGlobalScopes()->get());

        $page = $this->actingAs($registrar)->get($school->url("applicants/{$mine->id}"))->inertiaProps();

        $this->assertSame(
            ['id', 'name', 'email', 'relationship', 'joined'],
            array_keys($page['student']['guardians'][0]),
        );
        $this->assertStringNotContainsString('Pedro', json_encode($page));
        $this->assertStringNotContainsString($other->name, json_encode($page));
    }

    public function test_a_guardian_cannot_open_any_staff_screen_or_sign_in_as_staff(): void
    {
        [$school, $year, $cash, $registrar] = $this->openSchool();
        $application = $this->submitted($school, $year, $cash);
        $this->approve($registrar, $school, $application);

        $guardian = User::query()->where('email', 'maria.santos@example.com')->sole();
        $guardian->update(['password' => 'a-strong-password']);
        auth()->logout();

        $this->post($school->url('login'), ['email' => $guardian->email, 'password' => 'a-strong-password'])
            ->assertSessionHasErrors('credentials');
        $this->assertGuest();

        foreach (['/', 'applicants', "applicants/{$application->id}", 'staff', 'setup'] as $path) {
            $this->actingAs($guardian)->get($school->url($path))->assertForbidden();
        }

        $this->actingAs($guardian)->post($school->url("applicants/{$application->id}/approve"))->assertForbidden();
    }

    public function test_staff_are_warned_when_the_same_child_seems_to_have_applied_twice_this_year(): void
    {
        [$school, $year, $cash, $registrar] = $this->openSchool();
        $first = $this->submitted($school, $year, $cash);
        $second = $this->submitted($school, $year, $cash, ['guardian_email' => 'another@example.com']);
        $unrelated = $this->submitted($school, $year, $cash, ['fn' => 'Ana']);

        $lookalikes = $this->actingAs($registrar)->get($school->url("applicants/{$second->id}"))->inertiaProps('lookalikes');

        $this->assertSame([$first->reference], array_column($lookalikes, 'reference'));
        $this->assertSame([], $this->get($school->url("applicants/{$unrelated->id}"))->inertiaProps('lookalikes'));

        // A warning only: either can still be approved.
        $this->approve($registrar, $school, $second)->assertSessionHasNoErrors();
    }
}
