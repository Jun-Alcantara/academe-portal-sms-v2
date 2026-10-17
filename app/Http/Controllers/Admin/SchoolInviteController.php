<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\SchoolAdminInvitation;
use App\Models\School;
use App\Models\SchoolInvite;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Mail;

/**
 * Sending a school admin's invite again.
 *
 * Issuing a fresh invite revokes the one before it, so the link in the older
 * email stops working. A lost or expired email is then never a dead end, and
 * there is only ever one live link per school.
 */
class SchoolInviteController extends Controller
{
    public function store(School $school): RedirectResponse
    {
        /*
         * Once someone has accepted, there is nothing left to invite them to.
         * A fresh link would only lead to a page that tries to create a second
         * account on an email the system already holds — a dead end discovered
         * by the person who followed it, not by whoever sent it.
         */
        if ($school->admin !== null) {
            return back()->with(
                'status',
                "{$school->name} already has a school admin — {$school->admin->name} accepted the invite."
            );
        }

        $email = $school->invites()->forSchoolAdmin()->latest()->value('email');

        if ($email === null) {
            return back()->with('status', "{$school->name} has no invite to resend.");
        }

        [$invite, $token] = SchoolInvite::issueFor($school, $email);

        Mail::to($invite->email)->send(new SchoolAdminInvitation($school, $token));

        return back()->with('status', "A new invite has been sent to {$invite->email}.");
    }
}
