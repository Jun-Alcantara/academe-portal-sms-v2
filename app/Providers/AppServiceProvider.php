<?php

namespace App\Providers;

use App\Http\Requests\Admission\CheckApplicationStatusRequest;
use App\Http\Requests\Admission\SubmitApplicationRequest;
use App\Models\School;
use App\Models\User;
use App\Tenancy\CurrentSchool;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Spatie\Permission\Models\Role;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        /*
         * One school per request, resolved once by ResolveSchool and read
         * everywhere else. A singleton so the global scope, the permission
         * layer and the screens can never be looking at different schools.
         */
        $this->app->singleton(CurrentSchool::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        /*
         * School Admin holds every permission inside its own school, and that
         * can never be edited away, because a school must not be able to lock itself
         * out of its own system.
         *
         * Done as a bypass rather than by ticking every permission on the
         * role, because a ticked list goes stale the moment a feature adds a
         * permission: every school's School Admin would quietly lack it until
         * someone remembered to tick it.
         */
        Gate::before(function (User $user) {
            return $user->hasRole(School::ADMIN_ROLE) ? true : null;
        });

        /*
         * Roles are the School Admin's alone: changing one changes what many
         * people can do at once. Not a permission any role can be given, so it
         * is refused to everyone and the bypass above lets the School Admin in.
         */
        Gate::define('manage-roles', fn (User $user) => false);

        /*
         * A role or a staff member in an address is only ever looked for in
         * the school whose address it is. An id from another school finds
         * nothing, rather than something.
         */
        Route::bind('role', fn (string $id) => Role::query()
            ->where('school_id', app(CurrentSchool::class)->getOrFail()->id)
            ->findOrFail($id));

        /*
         * Every send of the public admission form, failed ones included, per
         * school and per place. Wide on purpose: a parent fixing mistakes
         * sends several times. How many applications go through is held
         * much lower, in SubmitApplicationRequest. Documents uploaded on the
         * form count too; their refusal is answered as JSON, since the page
         * asked for it without leaving.
         */
        RateLimiter::for('admission', fn (Request $request) => Limit::perHour(60)
            ->by(app(CurrentSchool::class)->getOrFail()->id.'|'.$request->ip())
            ->response(fn () => $request->expectsJson()
                ? response()->json(['message' => SubmitApplicationRequest::TOO_MANY], 429)
                : back()->withErrors([
                    SubmitApplicationRequest::FORM_ERROR => SubmitApplicationRequest::TOO_MANY,
                ])));

        /*
         * Lookups on the public application status page, per school and per
         * place. A reference number needs the guardian email beside it, so
         * this is about slowing down guessing, not about parents: one who
         * found their application is remembered and does not look it up again.
         */
        RateLimiter::for('admission-status', fn (Request $request) => Limit::perHour(20)
            ->by(app(CurrentSchool::class)->getOrFail()->id.'|'.$request->ip())
            ->response(fn () => back()->withErrors([
                CheckApplicationStatusRequest::FORM_ERROR => CheckApplicationStatusRequest::TOO_MANY,
            ])));

        Route::bind('staff', fn (string $id) => app(CurrentSchool::class)->getOrFail()
            ->users()
            ->findOrFail($id));
    }
}
