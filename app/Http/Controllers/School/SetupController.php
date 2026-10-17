<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Tenancy\CurrentSchool;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The screen a school admin lands on while their school is still being set up.
 *
 * It says what is missing and nothing more. Filling any of it in is the next
 * piece of work, and this screen is where it attaches — so the list below is
 * deliberately the same three things the decisions document names.
 */
class SetupController extends Controller
{
    public function __invoke(): Response
    {
        $school = app(CurrentSchool::class)->getOrFail();

        return Inertia::render('School/Setup', [
            'schoolName' => $school->name,
            'logoUrl' => $school->logoUrl(),
            'statusLabel' => $school->status->label(),
            'logoutUrl' => route('school.logout'),
            'steps' => [
                [
                    'title' => 'School year and terms',
                    'description' => 'The year this school is running, with its start and end dates, and the terms inside it.',
                ],
                [
                    'title' => 'Grade levels',
                    'description' => 'The levels this school teaches, grouped and ordered from lowest to highest.',
                ],
                [
                    'title' => 'Sections',
                    'description' => 'The sections under each grade level for this school year, each with its adviser.',
                ],
            ],
        ]);
    }
}
