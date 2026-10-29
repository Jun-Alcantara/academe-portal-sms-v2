<?php

namespace App\Admission;

use App\Models\Application;
use App\Models\School;
use Illuminate\Http\Request;

/**
 * The application a parent found on the status page, remembered in the
 * session so the reference number never sits in an address someone could
 * share.
 *
 * Kept by id, per school: production shares one session across every
 * school's address, so each school only ever looks inside its own
 * applications. Read again from the database each time, never copied.
 */
class RememberedApplication
{
    public function remember(Request $request, School $school, Application $application): void
    {
        $request->session()->put($this->key($school), $application->id);
    }

    /**
     * @param  list<string>  $with  relations to load
     */
    public function find(Request $request, School $school, array $with = []): ?Application
    {
        $id = $request->session()->get($this->key($school));

        return $id === null ? null : $school->applications()->with($with)->find($id);
    }

    public function forget(Request $request, School $school): void
    {
        $request->session()->forget($this->key($school));
    }

    private function key(School $school): string
    {
        return "admission_status.{$school->id}";
    }
}
