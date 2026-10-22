<?php

namespace App\SchoolYears;

use App\Enums\SchoolYearStatus;
use App\Models\School;
use App\Models\SchoolYear;
use Illuminate\Support\Facades\DB;

/**
 * Closes the running school year and hands the school over to the one
 * waiting.
 *
 * The handover is the whole point. A school always has exactly one running
 * school year, so closing is refused outright when there is no upcoming year
 * to take over rather than leaving the school with none.
 */
class CloseSchoolYear
{
    public function __construct(private readonly RecordTermSets $recorder) {}

    /**
     * The year waiting to take over, or null if there is none.
     *
     * A school plans one year ahead at a time, so there is at most one. It is
     * ordered anyway, so this answers the same way even if an older school
     * somehow carries two.
     */
    public function successor(School $school): ?SchoolYear
    {
        return $school->schoolYears()
            ->where('status', SchoolYearStatus::Upcoming)
            ->orderBy('starts_on')
            ->first();
    }

    /**
     * Whether this year can be closed at all.
     */
    public function canClose(School $school, SchoolYear $schoolYear): bool
    {
        return $schoolYear->status === SchoolYearStatus::Active
            && $this->successor($school) !== null;
    }

    /**
     * Closes the running year and starts the waiting one, or returns null if
     * there was nothing to hand over to.
     *
     * @return SchoolYear|null the year that is now running
     */
    public function close(School $school, SchoolYear $schoolYear): ?SchoolYear
    {
        return DB::transaction(function () use ($school, $schoolYear) {
            /*
             * Both rows are locked before anything is read, so two admins
             * closing at the same moment cannot each decide the other's year
             * is the one taking over.
             */
            $closing = $school->schoolYears()
                ->whereKey($schoolYear->getKey())
                ->lockForUpdate()
                ->first();

            if ($closing === null || $closing->status !== SchoolYearStatus::Active) {
                return null;
            }

            $successor = $school->schoolYears()
                ->where('status', SchoolYearStatus::Upcoming)
                ->orderBy('starts_on')
                ->lockForUpdate()
                ->first();

            if ($successor === null) {
                return null;
            }

            /*
             * Order matters, and the database is what makes it matter.
             * school_years.active_for_school_id is a stored generated column
             * under a unique index, so two active years cannot exist even for
             * an instant. Closing first frees the index; starting the next
             * one then fits. The other order fails on the index.
             */
            $closing->status = SchoolYearStatus::Closed;
            // A closed year takes no more applications, and can never be opened again.
            $closing->admission_open = false;
            $closing->save();

            $successor->status = SchoolYearStatus::Active;
            $successor->save();

            /*
             * The year that starts keeps the term sets its groups follow
             * right now, including an archived group that still has
             * sections or a price list in it.
             */
            $this->recorder->record($school, $successor);

            return $successor;
        });
    }
}
