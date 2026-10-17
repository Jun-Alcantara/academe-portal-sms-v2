<?php

namespace App\Providers;

use App\Models\School;
use App\Models\User;
use App\Tenancy\CurrentSchool;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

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
         * can never be edited away — a school must not be able to lock itself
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
    }
}
