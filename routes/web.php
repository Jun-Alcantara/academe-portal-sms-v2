<?php

use App\Enums\Permission;
use App\Http\Controllers\Admin\AuthenticatedSessionController as AdminAuthenticatedSessionController;
use App\Http\Controllers\Admin\ImpersonationController as AdminImpersonationController;
use App\Http\Controllers\Admin\SchoolController;
use App\Http\Controllers\Admin\SchoolInviteController;
use App\Http\Controllers\Admin\SchoolUserController;
use App\Http\Controllers\Admission\ApplicationStatusController;
use App\Http\Controllers\Admission\ApplicationUpdateController;
use App\Http\Controllers\Admission\DocumentController;
use App\Http\Controllers\Admission\OnlineAdmissionController;
use App\Http\Controllers\Admission\PlaceController;
use App\Http\Controllers\Admission\PreviewController;
use App\Http\Controllers\School\AdmissionController;
use App\Http\Controllers\School\AdmissionFormController;
use App\Http\Controllers\School\ApplicantController;
use App\Http\Controllers\School\ApplicationDecisionController;
use App\Http\Controllers\School\ApplicationDocumentController;
use App\Http\Controllers\School\AuthenticatedSessionController as SchoolAuthenticatedSessionController;
use App\Http\Controllers\School\DashboardController as SchoolDashboardController;
use App\Http\Controllers\School\EnrollmentController;
use App\Http\Controllers\School\Fees\DiscountTypeController;
use App\Http\Controllers\School\Fees\DueDateController;
use App\Http\Controllers\School\Fees\FeeCategoryController;
use App\Http\Controllers\School\Fees\FeeItemController;
use App\Http\Controllers\School\Fees\PaymentPlanController;
use App\Http\Controllers\School\Fees\ScheduleOfFeesController;
use App\Http\Controllers\School\GettingStartedController;
use App\Http\Controllers\School\GradeLevelArchiveController;
use App\Http\Controllers\School\GradeLevelController;
use App\Http\Controllers\School\ImpersonationController as SchoolImpersonationController;
use App\Http\Controllers\School\InvitationController;
use App\Http\Controllers\School\Payments\BulkChargeController;
use App\Http\Controllers\School\Payments\CollectPaymentController;
use App\Http\Controllers\School\Payments\ExtraChargeController;
use App\Http\Controllers\School\Payments\PaymentCategoryController;
use App\Http\Controllers\School\Payments\PaymentController;
use App\Http\Controllers\School\PaymentSettingsController;
use App\Http\Controllers\School\SchoolYearController as SchoolYearsController;
use App\Http\Controllers\School\SectionController;
use App\Http\Controllers\School\Setup\FinishController;
use App\Http\Controllers\School\Setup\GradeLevelsController;
use App\Http\Controllers\School\Setup\IndexController as SetupIndexController;
use App\Http\Controllers\School\Setup\SchoolDetailsController;
use App\Http\Controllers\School\Setup\SchoolYearController;
use App\Http\Controllers\School\Setup\SectionsController as SetupSectionsController;
use App\Http\Controllers\School\Setup\StartingPointController;
use App\Http\Controllers\School\Setup\TermSetsController;
use App\Http\Controllers\School\Staff\RoleController;
use App\Http\Controllers\School\Staff\StaffAccessController;
use App\Http\Controllers\School\Staff\StaffAvatarController;
use App\Http\Controllers\School\Staff\StaffController;
use App\Http\Controllers\School\StudentController;
use App\Http\Controllers\School\StudentDiscountController;
use App\Http\Controllers\School\StudentNumberController;
use App\Http\Middleware\EncryptHistoryWhenSecure;
use App\Http\Middleware\EnsureSchoolIsOpen;
use App\Http\Middleware\EnsureSchoolSetupIsComplete;
use App\Http\Middleware\EnsureUserBelongsToSchool;
use App\Http\Middleware\EnsureUserIsSuperAdmin;
use App\Http\Middleware\ResolveSchool;
use Illuminate\Http\Middleware\SetCacheHeaders;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/*
 * Every address in SMS v2 hangs off one base domain, and this is the only
 * file that knows how. Route::domain() matches on the host name alone and
 * never sees a port, so the port the base domain carries locally is stripped
 * here, but kept for link generation, which does need it.
 */
$baseDomain = (string) preg_replace('/:\d+$/', '', (string) config('schools.base_domain'));
$adminDomain = config('schools.admin_subdomain').'.'.$baseDomain;

/*
 * The Super Admin area, on an address of its own.
 *
 * Deliberately away from the addresses school staff sign in on: the account
 * that can reach every school should not be reachable from a page a school's
 * own people are used to seeing, where a copied or faked version would be
 * taken at face value.
 */
Route::domain($adminDomain)->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('login', [AdminAuthenticatedSessionController::class, 'create'])->name('login');
        /*
         * Named, even though nothing links to it: a route inside a named
         * group with no name of its own is registered under the group's
         * prefix alone, so a second one would collide with it.
         */
        Route::post('login', [AdminAuthenticatedSessionController::class, 'store'])
            ->name('login.store');
    });

    Route::middleware([
        'auth',
        EnsureUserIsSuperAdmin::class,
        /*
         * Three things together keep a signed-out dashboard off the screen.
         * The headers stop the browser storing the page; the middleware below
         * scrambles the copy the browser keeps for Back; and signing out
         * throws away the key, so those copies can no longer be read. Each
         * one on its own leaves a way for the dashboard to come back.
         */
        SetCacheHeaders::using(['no_store' => true, 'no_cache' => true, 'private' => true]),
        EncryptHistoryWhenSecure::class,
    ])->group(function () {
        // The school list is the Super Admin's landing screen: managing
        // schools is the whole of what this account is for.
        Route::get('/', [SchoolController::class, 'index'])->name('dashboard');
        Route::get('schools/create', [SchoolController::class, 'create'])->name('schools.create');
        Route::post('schools', [SchoolController::class, 'store'])->name('schools.store');
        Route::get('schools/{school}', [SchoolController::class, 'show'])->name('schools.show');
        Route::post('schools/{school}/invite', [SchoolInviteController::class, 'store'])
            ->name('schools.invite');
        // Scoped, so a user id from another school is a 404 rather than a
        // way to reach someone the page never listed.
        Route::scopeBindings()->group(function () {
            Route::post('schools/{school}/users', [SchoolUserController::class, 'store'])
                ->name('schools.users.store');
            Route::put('schools/{school}/users/{user}/password', [SchoolUserController::class, 'password'])
                ->name('schools.users.password');
            Route::post('schools/{school}/users/{user}/impersonate', [AdminImpersonationController::class, 'store'])
                ->name('schools.users.impersonate');
        });
        Route::post('logout', [AdminAuthenticatedSessionController::class, 'destroy'])->name('logout');
    });
});

/*
 * The component showcase is the design reference every SMS v2 screen is built
 * from: a workbench, not a feature. There is no authentication for it to sit
 * behind, so the environment decides: the routes are simply not registered
 * outside development, which makes them an ordinary 404 on a live site rather
 * than a page behind a guard that might be got around.
 *
 * Pinned to the bare base domain so it cannot shadow a school's own "/".
 */
if (! app()->isProduction()) {
    Route::domain($baseDomain)->group(function () {
        Route::get('/component-showcase', fn () => Inertia::render('ComponentShowcase'))
            ->name('component-showcase');

        // Nothing lives at the bare root yet, so send it to the showcase.
        Route::get('/', fn () => redirect()->route('component-showcase'))->name('home');
    });
}

/*
 * A school, on its own address.
 *
 * Registered without a domain constraint on purpose. A wildcard pattern such
 * as "{subdomain}.{$baseDomain}" would hand the subdomain to every controller
 * in the group as its first argument, quietly displacing the arguments those
 * methods actually declare. Instead ResolveSchool reads the host itself and
 * 404s anything that is not a school, which also catches the Super Admin's
 * address and the bare root, since neither belongs to a school. Registered
 * last so the two groups above win on the addresses that are theirs.
 */
Route::middleware(ResolveSchool::class)->name('school.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('login', [SchoolAuthenticatedSessionController::class, 'create'])->name('login');
        Route::post('login', [SchoolAuthenticatedSessionController::class, 'store'])->name('login.store');

        // The link from the invite email. Not behind "guest" by accident:
        // accepting one signs the new account in, which nobody already
        // signed in should be doing.
        Route::get('invite/{token}', [InvitationController::class, 'show'])->name('invitation');
        Route::post('invite/{token}', [InvitationController::class, 'store'])->name('invitation.store');

        // Where a guardian lands once their password is set. Nothing personal on it, so nothing to guard.
        Route::get('invite-accepted', [InvitationController::class, 'ready'])->name('invitation.ready');
    });

    /*
     * The one-time link from the Super Admin's "Log in as". Not behind
     * "guest": whoever this browser was signed in as here is replaced. The
     * token is one-time and lasts a minute; the limit stops guessing.
     */
    Route::get('impersonate/{token}', [SchoolImpersonationController::class, 'start'])
        ->middleware('throttle:30,1')
        ->name('impersonate');

    /*
     * The public admission form. No sign-in, and not "guest" either: a
     * staff member checking their own school's form must see what parents
     * see. Dark until the school has finished setup.
     *
     * Applications that go through are limited per hour from one place (see
     * SubmitApplicationRequest), every send more loosely (AppServiceProvider),
     * and the address lists per minute, since all are open to anyone.
     */
    Route::middleware(EnsureSchoolIsOpen::class)->prefix('online-admission')->name('admission')->group(function () {
        Route::get('/', [OnlineAdmissionController::class, 'show']);
        Route::post('/', [OnlineAdmissionController::class, 'store'])->middleware('throttle:admission')->name('.submit');

        // A document, uploaded the moment it is chosen. Counts towards the same limit as sending.
        Route::post('documents', [DocumentController::class, 'store'])->middleware('throttle:admission')->name('.documents');
        Route::get('received', [OnlineAdmissionController::class, 'received'])->name('.received');
        Route::get('places', PlaceController::class)->middleware('throttle:120,1')->name('.places');

        // Where a parent checks an application with its reference number and guardian email. Tries are limited per hour.
        Route::get('status', [ApplicationStatusController::class, 'show'])->name('.status');
        Route::post('status', [ApplicationStatusController::class, 'check'])->middleware('throttle:admission-status')->name('.status.check');
        Route::post('status/forget', [ApplicationStatusController::class, 'forget'])->name('.status.forget');

        // Changing an application the school sent back, found first on the status page. Held to the same loose limit as sending.
        Route::get('status/update', [ApplicationUpdateController::class, 'edit'])->name('.status.edit');
        Route::post('status/update', [ApplicationUpdateController::class, 'update'])->middleware('throttle:admission')->name('.status.update');

        // A draft of the form, by its own link. Never the live form; nothing can be sent from it.
        Route::get('preview/{token}', PreviewController::class)->middleware('throttle:60,1')->name('.preview');
    });

    Route::middleware([
        'auth',
        EnsureUserBelongsToSchool::class,
        SetCacheHeaders::using(['no_store' => true, 'no_cache' => true, 'private' => true]),
        EncryptHistoryWhenSecure::class,
    ])->group(function () {
        /*
         * The setup wizard. Outside the setup check, or it would redirect to
         * itself forever.
         *
         * Every step names the step it is, and EnsureSetupStepIsOpen refuses
         * anything further on than the admin has reached, and refuses the
         * lot once the school is open. Declaring that next to the route is
         * what keeps the guard from drifting away from the screen it guards.
         *
         * Each step is saved on its own request, so stopping half way loses
         * nothing that was already finished. Saves are POST throughout: step
         * one carries a file, and a wizard whose steps submit two different
         * ways is a wizard with two kinds of bug.
         */
        Route::get('setup', SetupIndexController::class)->name('setup');

        Route::prefix('setup')->name('setup.')->group(function () {
            Route::middleware('setup.step:school_details')->group(function () {
                Route::get('school', [SchoolDetailsController::class, 'show'])->name('school_details');
                Route::post('school', [SchoolDetailsController::class, 'update'])->name('school_details.save');
            });

            Route::middleware('setup.step:template')->group(function () {
                Route::get('starting-point', [StartingPointController::class, 'show'])->name('template');
                Route::post('starting-point', [StartingPointController::class, 'update'])->name('template.save');
            });

            Route::middleware('setup.step:term_sets')->group(function () {
                Route::get('terms', [TermSetsController::class, 'show'])->name('term_sets');
                Route::post('terms', [TermSetsController::class, 'update'])->name('term_sets.save');
            });

            Route::middleware('setup.step:grade_levels')->group(function () {
                Route::get('grade-levels', [GradeLevelsController::class, 'show'])->name('grade_levels');
                Route::post('grade-levels', [GradeLevelsController::class, 'update'])->name('grade_levels.save');
            });

            Route::middleware('setup.step:school_year')->group(function () {
                Route::get('school-year', [SchoolYearController::class, 'show'])->name('school_year');
                Route::post('school-year', [SchoolYearController::class, 'update'])->name('school_year.save');
            });

            Route::middleware('setup.step:sections')->group(function () {
                Route::get('sections', [SetupSectionsController::class, 'show'])->name('sections');
                Route::post('sections', [SetupSectionsController::class, 'update'])->name('sections.save');
            });

            Route::middleware('setup.step:finish')->group(function () {
                Route::get('finish', [FinishController::class, 'show'])->name('finish');
                Route::post('finish', [FinishController::class, 'store'])->name('finish.save');
            });
        });

        Route::post('logout', [SchoolAuthenticatedSessionController::class, 'destroy'])->name('logout');

        // The Super Admin, signed in as someone here, going back to their own area.
        Route::post('impersonate/stop', [SchoolImpersonationController::class, 'stop'])->name('impersonate.stop');

        Route::middleware(EnsureSchoolSetupIsComplete::class)->group(function () {
            Route::get('/', SchoolDashboardController::class)->name('dashboard');

            /*
             * The dashboard's Getting started list, put away or brought
             * back. No permission needed: each only changes the person's
             * own view of their own dashboard.
             */
            Route::post('getting-started/hide', [GettingStartedController::class, 'hide'])->name('getting_started.hide');
            Route::post('getting-started/show', [GettingStartedController::class, 'show'])->name('getting_started.show');

            /*
             * Grade levels and sections outside the wizard. Without these a
             * school could never fix its grade order once setup was over,
             * and one that skipped the sections step could never add one.
             *
             * Saving grade levels never removes anything. Archiving is an
             * address of its own, for the same reason removing a fee item
             * is: only the server may say what still relies on a row.
             */
            Route::middleware('can:'.Permission::ManageGradeLevelsAndSections->value)->group(function () {
                Route::get('grade-levels', [GradeLevelController::class, 'index'])->name('grade_levels');
                Route::post('grade-levels', [GradeLevelController::class, 'save'])->name('grade_levels.save');

                // Archived, never deleted: there is no address that removes one.
                Route::post('grade-levels/levels/{gradeLevel}/archive', [GradeLevelArchiveController::class, 'archiveLevel'])->name('grade_levels.levels.archive');
                Route::post('grade-levels/levels/{gradeLevel}/restore', [GradeLevelArchiveController::class, 'restoreLevel'])->name('grade_levels.levels.restore');
                Route::post('grade-levels/groups/{levelCategory}/archive', [GradeLevelArchiveController::class, 'archiveGroup'])->name('grade_levels.groups.archive');
                Route::post('grade-levels/groups/{levelCategory}/restore', [GradeLevelArchiveController::class, 'restoreGroup'])->name('grade_levels.groups.restore');

                // The year is in the address, so it decides where a save lands rather than the body.
                Route::get('sections', [SectionController::class, 'index'])->name('sections');
                Route::post('sections/{schoolYear}', [SectionController::class, 'update'])->name('sections.update');
            });

            /*
             * School years after setup. The wizard creates the first one and
             * nothing else ever could, so without this a school could never
             * start its second year.
             *
             * Closing and removing are their own addresses rather than part
             * of the save. Whether a year may close at all depends on next
             * year existing, and only the server may answer that. See
             * SchoolYearController::close.
             */
            Route::middleware('can:'.Permission::ManageSchoolYears->value)
                ->prefix('school-years')
                ->name('school_years')
                ->group(function () {
                    Route::get('/', [SchoolYearsController::class, 'index']);
                    Route::post('/', [SchoolYearsController::class, 'store'])->name('.store');
                    Route::post('{schoolYear}', [SchoolYearsController::class, 'update'])->name('.update');
                    Route::post('{schoolYear}/close', [SchoolYearsController::class, 'close'])->name('.close');
                    Route::post('{schoolYear}/remove', [SchoolYearsController::class, 'destroy'])->name('.destroy');
                });

            /*
             * Staff. Manage staff gets someone in; what they may then do to
             * whom (which roles they can give, whose account they can switch
             * off) is StaffRules' to decide, on every action.
             */
            Route::middleware('can:'.Permission::ManageStaff->value)->prefix('staff')->name('staff')->group(function () {
                Route::get('/', [StaffController::class, 'index']);
                Route::get('invite', [StaffController::class, 'create'])->name('.create');
                Route::post('/', [StaffController::class, 'store'])->name('.store');
                Route::get('{staff}', [StaffController::class, 'show'])->name('.show');
                Route::post('{staff}', [StaffController::class, 'update'])->name('.update');
                Route::post('{staff}/avatar', [StaffAvatarController::class, 'update'])->name('.avatar');
                Route::post('{staff}/avatar/remove', [StaffAvatarController::class, 'destroy'])->name('.avatar.remove');
                Route::post('{staff}/roles', [StaffAccessController::class, 'roles'])->name('.roles');
                Route::post('{staff}/resend', [StaffAccessController::class, 'resend'])->name('.resend');
                Route::post('{staff}/deactivate', [StaffAccessController::class, 'deactivate'])->name('.deactivate');
                Route::post('{staff}/reactivate', [StaffAccessController::class, 'reactivate'])->name('.reactivate');
            });

            /*
             * Fee setup: what the school charges for, and the ways those
             * charges can be paid. One permission covers both, because a
             * price list is meaningless without the items it prices.
             *
             * Removing is its own address rather than part of the save.
             * What a school no longer wants and what a price list still
             * relies on are different questions, and only the server may
             * answer the second one. See FeeItemController::destroy.
             */
            Route::middleware('can:'.Permission::ManageFeeSetup->value)
                ->prefix('fees')
                ->name('fees.')
                ->group(function () {
                    Route::get('items', [FeeItemController::class, 'index'])->name('items');
                    Route::post('items', [FeeItemController::class, 'save'])->name('items.save');
                    Route::post('items/{item}/remove', [FeeItemController::class, 'destroy'])->name('items.destroy');

                    // How the items are grouped. A short list, saved whole.
                    Route::post('categories', [FeeCategoryController::class, 'update'])->name('categories.update');

                    /*
                     * The schedule of fees: what each grade level costs,
                     * for one school year. Last of the three, because it
                     * needs both lists above it before it has a table to
                     * draw: rows are the fee items, columns the plans.
                     */
                    Route::get('schedule', [ScheduleOfFeesController::class, 'index'])->name('schedule');
                    Route::post('schedule', [ScheduleOfFeesController::class, 'save'])->name('schedule.save');
                    Route::post('schedule/copy', [ScheduleOfFeesController::class, 'copy'])->name('schedule.copy');

                    Route::get('plans', [PaymentPlanController::class, 'index'])->name('plans');
                    Route::post('plans', [PaymentPlanController::class, 'save'])->name('plans.save');
                    Route::post('plans/{plan}/remove', [PaymentPlanController::class, 'destroy'])->name('plans.destroy');

                    /*
                     * Due dates get a screen of their own. They belong to a
                     * school year rather than to the plan, and are the only
                     * part of a plan rewritten every June. Asking for them
                     * beside the names meant one screen doing two jobs.
                     *
                     * Kept under plans/ so the side menu still lights up
                     * Payment plans while you are on it: the menu matches
                     * on a page being beneath an entry, and a screen that
                     * highlights nothing reads as a screen you got lost on.
                     */
                    Route::get('plans/due-dates', [DueDateController::class, 'index'])->name('due_dates');
                    Route::post('plans/due-dates', [DueDateController::class, 'update'])->name('due_dates.save');
                    Route::post('plans/due-dates/copy', [DueDateController::class, 'copy'])->name('due_dates.copy');

                    /*
                     * The discounts a school offers. Saved whole, order
                     * included, because the order is the order they apply
                     * in and changes what a family pays.
                     */
                    Route::get('discounts', [DiscountTypeController::class, 'index'])->name('discounts');
                    Route::post('discounts', [DiscountTypeController::class, 'save'])->name('discounts.save');
                });

            /*
             * How the school takes payment. Its own permission rather than
             * fee setup's: choosing where money goes, and writing down a
             * bank account, is not the same trust as naming fee items.
             */
            Route::middleware('can:'.Permission::ManagePaymentSettings->value)
                ->prefix('settings/payment')
                ->name('settings.payment')
                ->group(function () {
                    Route::get('/', [PaymentSettingsController::class, 'index']);
                    Route::post('/', [PaymentSettingsController::class, 'save'])->name('.save');
                });

            // How money reaches the school, which the cashier and the payment methods pick from (SV-042).
            Route::middleware('can:'.Permission::ManagePaymentSettings->value)
                ->prefix('settings/payment-categories')
                ->name('settings.payment_categories')
                ->group(function () {
                    Route::get('/', [PaymentCategoryController::class, 'index']);
                    Route::post('/', [PaymentCategoryController::class, 'save'])->name('.save');
                });

            /*
             * Admission from the school's side. Which years take
             * applications and how the form behaves is one permission;
             * reading what came in is another, because a registrar who
             * reviews applicants need not be able to close admission.
             */
            Route::middleware('can:'.Permission::ManageAdmissionForm->value)
                ->prefix('admission')
                ->name('admission.settings')
                ->group(function () {
                    Route::get('/', [AdmissionController::class, 'index']);
                    Route::post('/', [AdmissionController::class, 'save'])->name('.save');
                    Route::post('years/{schoolYear}', [AdmissionController::class, 'switch'])->name('.year');
                });

            // The form builder. Save goes live; a draft is kept aside with a preview link of its own.
            Route::middleware('can:'.Permission::ManageAdmissionForm->value)
                ->prefix('admission/form')
                ->name('admission.form')
                ->group(function () {
                    Route::get('/', [AdmissionFormController::class, 'edit']);
                    Route::post('/', [AdmissionFormController::class, 'save'])->name('.save');
                    Route::post('draft', [AdmissionFormController::class, 'saveDraft'])->name('.draft');
                    Route::post('draft/discard', [AdmissionFormController::class, 'discard'])->name('.discard');
                });

            /*
             * What came in, and the files sent with it. A file is opened by
             * asking for it, which hands back a link that works for five
             * minutes and only for someone who could have asked; see
             * ApplicationDocumentController.
             */
            Route::middleware('can:'.Permission::ReviewApplicants->value)
                ->prefix('applicants')
                ->name('applicants')
                ->group(function () {
                    Route::get('/', [ApplicantController::class, 'index']);
                    Route::get('{application}', [ApplicantController::class, 'show'])->name('.show');

                    // Each decided once, under a lock; see DecideApplication.
                    Route::post('{application}/approve', [ApplicationDecisionController::class, 'approve'])->name('.approve');
                    Route::post('{application}/decline', [ApplicationDecisionController::class, 'decline'])->name('.decline');

                    // Not decisions: both leave the application open for one later.
                    Route::post('{application}/send-back', [ApplicationDecisionController::class, 'sendBack'])->name('.send-back');
                    Route::post('{application}/waitlist', [ApplicationDecisionController::class, 'waitlist'])->name('.waitlist');

                    Route::get('{application}/documents/{document}', [ApplicationDocumentController::class, 'show'])
                        ->name('.document');
                    Route::get('{application}/documents/{document}/file', [ApplicationDocumentController::class, 'file'])
                        ->middleware('signed')
                        ->name('.document.file');
                });

            /*
             * Students, and taking them from Pending enrollment to Enrolled.
             * The year being enrolled is in the address, scoped to the
             * student, so one student's address never reaches another's
             * record. Discounts need Give discounts as well (SV-028).
             */
            Route::middleware('can:'.Permission::EnrollStudents->value)
                ->prefix('students')
                ->name('students')
                ->group(function () {
                    Route::get('/', [StudentController::class, 'index']);
                    Route::get('{student}', [StudentController::class, 'show'])->name('.show');

                    Route::scopeBindings()->group(function () {
                        Route::get('{student}/years/{year}/enroll', [EnrollmentController::class, 'create'])->name('.enroll');
                        Route::post('{student}/years/{year}/enroll', [EnrollmentController::class, 'store'])->name('.enroll.store');

                        // Only while nothing has been paid; see CancelEnrollment.
                        Route::post('{student}/years/{year}/cancel', [EnrollmentController::class, 'cancel'])->name('.cancel');

                        Route::middleware('can:'.Permission::GiveDiscounts->value)->group(function () {
                            Route::post('{student}/years/{year}/discounts', [StudentDiscountController::class, 'store'])->name('.discounts.store');
                            Route::post('{student}/years/{year}/discounts/{discount}/remove', [StudentDiscountController::class, 'destroy'])->name('.discounts.remove');
                        });
                    });
                });

            /*
             * The cashier's counter (SV-042): find a student, see what they
             * owe, write down what the family paid. Its own permission, as
             * a cashier takes money without enrolling anyone.
             */
            Route::middleware('can:'.Permission::RecordPayments->value)
                ->prefix('payments/collect')
                ->name('payments.collect')
                ->group(function () {
                    Route::get('/', [CollectPaymentController::class, 'index']);
                    Route::get('{student}', [CollectPaymentController::class, 'show'])->name('.show');
                    Route::post('{student}', [CollectPaymentController::class, 'store'])->name('.store');
                });

            /*
             * Extra charges (SV-045): a charge added to one student, such as
             * a second uniform, or to many at once, such as a field trip.
             * Their own permission, as a cashier charges without enrolling
             * anyone. Removing one is for whoever may add them.
             */
            Route::middleware('can:'.Permission::AddCharges->value)->group(function () {
                Route::prefix('payments/charges')
                    ->name('payments.charges')
                    ->group(function () {
                        Route::get('/', [ExtraChargeController::class, 'index']);
                        Route::get('{student}', [ExtraChargeController::class, 'show'])->name('.show');
                        Route::post('{student}', [ExtraChargeController::class, 'store'])->name('.store');
                        Route::post('{student}/{charge}/remove', [ExtraChargeController::class, 'remove'])->name('.remove');
                    });

                Route::prefix('payments/bulk-charges')
                    ->name('payments.bulk_charges')
                    ->group(function () {
                        Route::get('/', [BulkChargeController::class, 'index']);
                        Route::get('create', [BulkChargeController::class, 'create'])->name('.create');
                        Route::post('/', [BulkChargeController::class, 'store'])->name('.store');
                        Route::get('{bulkCharge}', [BulkChargeController::class, 'show'])->name('.show');
                        Route::post('{bulkCharge}/students', [BulkChargeController::class, 'addStudents'])->name('.students');
                    });
            });

            // Every payment in a date range, with totals to count the drawer by.
            Route::get('payments', [PaymentController::class, 'index'])
                ->middleware('can:'.Permission::ViewFeeReports->value)
                ->name('payments');

            // Never edited or deleted; voiding gives back what it paid and keeps it on record.
            Route::post('payments/{payment}/void', [PaymentController::class, 'void'])
                ->middleware('can:'.Permission::VoidPayments->value)
                ->name('payments.void');

            // A student number corrected by hand. Unique within the school; see UpdateStudentNumberRequest.
            Route::post('students/{student}/number', [StudentNumberController::class, 'update'])
                ->middleware('can:'.Permission::EditStudentNumbers->value)
                ->name('students.number');

            /*
             * Roles are the School Admin's alone, because changing one changes
             * what everyone holding it can do at once.
             */
            Route::middleware('can:manage-roles')->prefix('roles')->name('roles')->group(function () {
                Route::get('/', [RoleController::class, 'index']);
                Route::get('new', [RoleController::class, 'create'])->name('.create');
                Route::post('/', [RoleController::class, 'store'])->name('.store');
                Route::get('{role}', [RoleController::class, 'edit'])->name('.edit');
                Route::post('{role}', [RoleController::class, 'update'])->name('.update');
                Route::post('{role}/remove', [RoleController::class, 'destroy'])->name('.destroy');
            });
        });
    });
});
