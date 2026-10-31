<?php

namespace App\Http\Controllers\School\Setup;

use App\Enums\SetupStep;
use App\Http\Requests\School\Setup\UpdateSchoolDetailsRequest;
use App\Models\School;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Inertia\Response;

/**
 * Step one: check the school's name and logo.
 *
 * The Super Admin typed these when the school was created, which means they
 * may well be wrong: a name spelt from an email, a logo someone sent in a
 * hurry. This is the school's first chance to correct them.
 */
class SchoolDetailsController extends SetupStepController
{
    protected function step(): SetupStep
    {
        return SetupStep::SchoolDetails;
    }

    public function show(): Response
    {
        $school = $this->school();

        return $this->render('SchoolDetails', [
            'details' => [
                'name' => $school->name,
                'logoUrl' => $school->logoUrl(),
                /*
                 * Editable here and nowhere else. The code goes inside every
                 * student number the school gives out, and during setup there
                 * are none yet, so this is the last moment correcting it
                 * costs nothing.
                 */
                'prefix' => $school->prefix,
            ],
            'maxLogoKilobytes' => config('schools.max_logo_kilobytes'),
        ]);
    }

    public function update(UpdateSchoolDetailsRequest $request): RedirectResponse
    {
        $school = $this->school();
        $attributes = [
            'name' => $request->validated('name'),
            'prefix' => $request->validated('prefix'),
        ];

        if ($request->hasFile('logo')) {
            /*
             * The new file is stored before the old one is forgotten, and the
             * old one deleted only once the record points at the new one. A
             * school holding a path to a file that is gone shows a broken
             * logo on every screen it has.
             */
            $previous = $school->logo_path;
            $attributes['logo_path'] = $request->file('logo')->store(School::uploadFolder($school->subdomain, 'logos'), 'public');

            $school->update($attributes);
            Storage::disk('public')->delete($previous);

            return $this->continue();
        }

        $school->update($attributes);

        return $this->continue();
    }
}
