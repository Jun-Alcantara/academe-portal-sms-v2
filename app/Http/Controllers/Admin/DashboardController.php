<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The Super Admin's landing screen.
 *
 * Deliberately empty: it carries no counts, no school list and no figures.
 * Those arrive with the school-management work, which is what will give this
 * screen something true to show.
 */
class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('Admin/Dashboard', [
            // Handed down rather than written into the screen — see the
            // sign-in controller for why.
            'dashboardUrl' => route('admin.dashboard'),
            'logoutUrl' => route('admin.logout'),
        ]);
    }
}
