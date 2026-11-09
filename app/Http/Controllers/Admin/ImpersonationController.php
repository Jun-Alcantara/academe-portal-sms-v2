<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Models\User;
use App\Staff\Impersonation;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * The Super Admin's "Log in as" button: sends the browser to the person's
 * school, where a one-time link signs them in as that person.
 */
class ImpersonationController extends Controller
{
    public function store(Request $request, School $school, User $user, Impersonation $impersonation): Response
    {
        abort_unless(
            $impersonation->canBecome($user, $school),
            409,
            'Only someone who has joined and is not deactivated can be signed in as.'
        );

        // Another address, so a full visit rather than an Inertia one.
        return Inertia::location($impersonation->issue($request->user(), $user));
    }
}
