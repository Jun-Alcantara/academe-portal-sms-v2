<?php

namespace App\Dashboard;

use App\Admission\PaymentStructure;
use App\Models\School;
use App\Models\SchoolYear;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * The School Admin's "Getting started" list on the dashboard: what is left
 * to set up before the school can take its first students, in the order it
 * is best done.
 *
 * Every tick is read from the school's own records on every visit, never
 * stored, so a step ticks itself the moment it is done and unticks again
 * if it is undone: a fee item hidden, a due date cleared, admission closed.
 * Where the records cannot tell (a payment page chosen and saved looks just
 * like one nobody has opened), the save itself leaves a date on the school.
 *
 * A step made of parts is done only when every part is. Each step's check
 * is its own small method, so this file reads like the list it builds.
 *
 * Runs on every dashboard visit, so each check is a query or two, and the
 * whole list costs the same however much the school has set up.
 */
class GettingStarted
{
    public function __construct(private readonly PaymentStructure $structure) {}

    /**
     * The list for this person at this school, or null for anyone but a
     * School Admin: setting up the school is theirs to do, and the list
     * would only point everyone else at screens they cannot open.
     *
     * Hidden is this person's own choice and leaves the list as it is, so
     * the dashboard can still offer to bring it back.
     *
     * @return array{hidden: bool, hideUrl: string, showUrl: string, doneCount: int, total: int, steps: list<array{key: string, title: string, description: string, url: string, done: bool, parts: list<array{label: string, done: bool, url: string}>}>}|null
     */
    public function for(School $school, User $user): ?array
    {
        if (! $user->isSchoolAdmin()) {
            return null;
        }

        $year = $school->activeSchoolYear()->first();

        $steps = [
            $this->staff($school),
            $this->fees($school, $year),
            $this->discounts($school),
            $this->payment($school),
            $this->admission($school),
        ];

        // Only a school that chose to skip sections during setup is reminded about them.
        if ($school->sections_skipped_at !== null) {
            $steps[] = $this->sections($school, $year);
        }

        return [
            'hidden' => $user->getting_started_hidden_at !== null,
            'hideUrl' => route('school.getting_started.hide'),
            'showUrl' => route('school.getting_started.show'),
            'doneCount' => count(array_filter($steps, fn (array $step) => $step['done'])),
            'total' => count($steps),
            'steps' => $steps,
        ];
    }

    /**
     * Roles first, because every invite asks which roles the person gets.
     *
     * The roles are checked once the School Admin says the ready-made ones
     * work, or creates, changes or removes one: the ready-made roles look the
     * same whether anyone has looked at them or not, so only that date says.
     *
     * Staff are invited once anyone besides the School Admin who opened the
     * school has an account here and has not been switched off. Someone
     * invited who has not joined yet counts: inviting them was the step.
     *
     * @return array{key: string, title: string, description: string, url: string, done: bool, parts: list<array{label: string, done: bool, url: string}>}
     */
    private function staff(School $school): array
    {
        $founderId = $school->admin()->value('users.id');

        $invited = $school->users()
            ->whereNull('deactivated_at')
            ->when($founderId !== null, fn (Builder $users) => $users->whereKeyNot($founderId))
            ->exists();

        // Marked, so the Roles page offers a way straight back here.
        $fromHere = ['from' => 'getting-started'];

        return $this->stepInParts(
            'staff',
            'Invite your staff',
            'Check the roles first: Registrar, Cashier and Teacher are ready to use, and you can add your own. Then invite each person and give them their roles.',
            'school.roles',
            [
                $this->part('Roles checked', $school->roles_checked_at !== null, 'school.roles', $fromHere),
                $this->part('Staff invited', $invited, 'school.staff.create'),
            ],
            $fromHere,
        );
    }

    /**
     * Read for the school year now running, the one families are paying for.
     * With no year running there is nothing to price, so the two parts that
     * belong to a year are not done.
     *
     * @return array{key: string, title: string, description: string, url: string, done: bool, parts: list<array{label: string, done: bool, url: string}>}
     */
    private function fees(School $school, ?SchoolYear $year): array
    {
        $progress = $year === null
            ? ['plansDated' => false, 'everyLevelPriced' => false]
            : $this->structure->progress($school, $year);

        return $this->stepInParts(
            'fees',
            'Set up your fees',
            'What you charge, how parents can pay, and the price list for each grade level.',
            'school.fees.items',
            [
                $this->part('Fee items', $school->feeItems()->inUse()->exists(), 'school.fees.items'),
                $this->part('Payment plans and their due dates', $progress['plansDated'], 'school.fees.plans'),
                $this->part('Schedule of fees for every grade level', $progress['everyLevelPriced'], 'school.fees.schedule'),
            ],
        );
    }

    /**
     * @return array{key: string, title: string, description: string, url: string, done: bool, parts: list<array{label: string, done: bool, url: string}>}
     */
    private function discounts(School $school): array
    {
        return $this->step(
            'discounts',
            'Set up discount types',
            'The discounts your school gives, such as sibling or scholarship discounts.',
            'school.fees.discounts',
            $school->discountTypes()->exists(),
        );
    }

    /**
     * Done once the payment settings have been saved, either way. Staying on
     * the Academe Portal page is a fine choice, but only a save says someone
     * made it.
     *
     * @return array{key: string, title: string, description: string, url: string, done: bool, parts: list<array{label: string, done: bool, url: string}>}
     */
    private function payment(School $school): array
    {
        return $this->step(
            'payment',
            'Choose how you take payment',
            'Pick the Academe Portal payment page, or write your own payment instructions.',
            'school.settings.payment',
            $school->payment_settings_saved_at !== null,
        );
    }

    /**
     * The form counts as checked once it has been saved live, even unchanged.
     * A draft does not count: parents still see the form as it was.
     *
     * @return array{key: string, title: string, description: string, url: string, done: bool, parts: list<array{label: string, done: bool, url: string}>}
     */
    private function admission(School $school): array
    {
        return $this->stepInParts(
            'admission',
            'Get admission ready',
            'Check the admission form, write your privacy text, then open admission.',
            'school.admission.settings',
            [
                $this->part('Admission form saved', $school->admission_form_saved_at !== null, 'school.admission.form'),
                $this->part('Privacy text written', filled($school->admission_privacy_text), 'school.admission.settings'),
                $this->part(
                    'Admission open for a school year',
                    $school->schoolYears()->takingApplications()->exists(),
                    'school.admission.settings',
                ),
            ],
        );
    }

    /**
     * Sections of the running year, under grade levels still in use, counted
     * in one query. "Every section has an adviser" needs at least one
     * section: with none, there is nobody's adviser to have picked.
     *
     * @return array{key: string, title: string, description: string, url: string, done: bool, parts: list<array{label: string, done: bool, url: string}>}
     */
    private function sections(School $school, ?SchoolYear $year): array
    {
        $counts = $year?->sections()
            ->whereIn('grade_level_id', $school->gradeLevels()->inUse()->select('grade_levels.id'))
            ->toBase()
            ->selectRaw('count(*) as added, count(adviser_id) as advised')
            ->first();

        $added = (int) ($counts->added ?? 0);
        $advised = (int) ($counts->advised ?? 0);

        return $this->stepInParts(
            'sections',
            'Add sections and pick advisers',
            'You skipped sections during setup. Add them for this school year and give each one an adviser.',
            'school.sections',
            [
                $this->part('Sections added', $added > 0, 'school.sections'),
                $this->part('Every section has an adviser', $added > 0 && $advised === $added, 'school.sections'),
            ],
        );
    }

    /**
     * A step that is done or not as a whole.
     *
     * @param  array<string, string>  $query  Added to the address, such as where the visit came from.
     * @return array{key: string, title: string, description: string, url: string, done: bool, parts: list<array{label: string, done: bool, url: string}>}
     */
    private function step(string $key, string $title, string $description, string $route, bool $done, array $query = []): array
    {
        return [
            'key' => $key,
            'title' => $title,
            'description' => $description,
            'url' => route($route, $query),
            'done' => $done,
            'parts' => [],
        ];
    }

    /**
     * A step that is done only when every one of its parts is.
     *
     * @param  list<array{label: string, done: bool, url: string}>  $parts
     * @param  array<string, string>  $query  Added to the address, such as where the visit came from.
     * @return array{key: string, title: string, description: string, url: string, done: bool, parts: list<array{label: string, done: bool, url: string}>}
     */
    private function stepInParts(string $key, string $title, string $description, string $route, array $parts, array $query = []): array
    {
        $done = collect($parts)->every(fn (array $part) => $part['done']);

        return [...$this->step($key, $title, $description, $route, $done, $query), 'parts' => $parts];
    }

    /**
     * @param  array<string, string>  $query  Added to the address, such as where the visit came from.
     * @return array{label: string, done: bool, url: string}
     */
    private function part(string $label, bool $done, string $route, array $query = []): array
    {
        return ['label' => $label, 'done' => $done, 'url' => route($route, $query)];
    }
}
