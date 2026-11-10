<?php

namespace App\Http\Middleware;

use App\Enums\Permission;
use App\Staff\Impersonation;
use App\Tenancy\CurrentSchool;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'auth' => [
                /*
                 * Only what a screen actually draws: a name and an email for
                 * the top bar. The whole user is not shared: it would put
                 * every column the model gains, now and later, into the HTML
                 * of every page, where anyone can read it.
                 */
                'user' => $request->user() ? [
                    'name' => $request->user()->name,
                    'email' => $request->user()->email,
                ] : null,
            ],

            /*
             * The school whose address this is, or null on the Super Admin's.
             * Same restraint as the user above: only what a screen draws, so
             * the whole model never ends up in the HTML of every page.
             */
            'school' => fn () => app(CurrentSchool::class)->get() === null ? null : [
                'name' => app(CurrentSchool::class)->getOrFail()->name,
                'logoUrl' => app(CurrentSchool::class)->getOrFail()->logoUrl(),
                'status' => app(CurrentSchool::class)->getOrFail()->status->value,
                'menu' => $this->schoolMenu($request),
            ],

            /*
             * Set while the Super Admin is signed in as someone at a school,
             * so every page can say so and offer the way back.
             */
            'impersonating' => fn () => app(CurrentSchool::class)->get() !== null
                && $request->user() !== null
                && $request->session()->has(Impersonation::SESSION_KEY)
                ? ['stopUrl' => route('school.impersonate.stop')]
                : null,

            /*
             * One-off messages after an action, such as "the school was created".
             * A closure, so it is read at render time, after the controller
             * that set it has run.
             */
            'flash' => [
                'status' => fn () => $request->session()->get('status'),
                // Something the person should know went other than they
                // asked, e.g. being sent away from a page they cannot open.
                'warning' => fn () => $request->session()->get('warning'),
                /*
                 * New for every message, so the same words twice in a row
                 * still count as two messages. Inertia keeps the old props
                 * object when a new answer equals it, and a toast watching
                 * for a change would never see the second one.
                 */
                'id' => fn () => $request->session()->has('status') || $request->session()->has('warning')
                    ? (string) Str::uuid()
                    : null,
            ],
        ];
    }

    /**
     * Where the school's side menu leads, or null while setup is unfinished.
     *
     * Null rather than a shorter list: a school being set up has nowhere else
     * to go, and EnsureSchoolSetupIsComplete would only send each of these
     * links straight back to the wizard.
     *
     * Each item is asked the same question its route asks, so the menu only
     * offers what the person can open. Hiding a link is not the protection,
     * since the route refuses on its own. It just stops the menu lying.
     *
     * @return list<array{key: string, href: string}>|null
     */
    private function schoolMenu(Request $request): ?array
    {
        $user = $request->user();

        if ($user === null || app(CurrentSchool::class)->getOrFail()->status->isPendingSetup()) {
            return null;
        }

        $items = [
            'dashboard' => true,
            'school_years' => $user->can(Permission::ManageSchoolYears->value),
            'grade_levels' => $user->can(Permission::ManageGradeLevelsAndSections->value),
            'sections' => $user->can(Permission::ManageGradeLevelsAndSections->value),
            'fees.items' => $user->can(Permission::ManageFeeSetup->value),
            'fees.plans' => $user->can(Permission::ManageFeeSetup->value),
            'fees.schedule' => $user->can(Permission::ManageFeeSetup->value),
            'fees.discounts' => $user->can(Permission::ManageFeeSetup->value),
            'applicants' => $user->can(Permission::ReviewApplicants->value),
            'admission.settings' => $user->can(Permission::ManageAdmissionForm->value),
            'students' => $user->can(Permission::EnrollStudents->value),
            'payments.collect' => $user->can(Permission::RecordPayments->value),
            'payments.charges' => $user->can(Permission::AddCharges->value),
            'payments.bulk_charges' => $user->can(Permission::AddCharges->value),
            'payments' => $user->can(Permission::ViewFeeReports->value),
            'staff' => $user->can(Permission::ManageStaff->value),
            'roles' => $user->can('manage-roles'),
            'settings.payment' => $user->can(Permission::ManagePaymentSettings->value),
            'settings.payment_categories' => $user->can(Permission::ManagePaymentSettings->value),
        ];

        return collect($items)
            ->filter()
            ->keys()
            ->map(fn (string $key) => ['key' => $key, 'href' => route("school.{$key}")])
            ->all();
    }
}
