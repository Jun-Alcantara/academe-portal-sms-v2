<?php

namespace App\Setup;

use App\Models\School;
use App\Models\TermSet;
use Illuminate\Support\Facades\DB;

/**
 * Writes the Terms step: the school's term sets and the terms inside them,
 * as one picture rather than a row at a time.
 *
 * Rows that arrive with an id are updated, rows without one are created, and
 * anything the screen no longer carries is removed. Matching on id rather
 * than rebuilding the lot is what keeps a term's identity — and so the dates
 * recorded against it on a school year — alive through a rename or a
 * reordering.
 *
 * Order is the order the rows arrive in. The screen is the thing being
 * dragged, so the screen is what says what the order is.
 */
class SyncTermSets
{
    /**
     * @param  list<array{id: int|null, name: string, terms: list<array{id: int|null, name: string}>}>  $termSets
     */
    public function sync(School $school, array $termSets): void
    {
        DB::transaction(function () use ($school, $termSets) {
            $keptTermSets = [];
            $keptTerms = [];

            foreach ($termSets as $position => $input) {
                $termSet = $this->upsert($school, $input, $position);
                $keptTermSets[] = $termSet->id;

                foreach ($this->syncTerms($school, $termSet, $input['terms']) as $id) {
                    $keptTerms[] = $id;
                }
            }

            /*
             * Both deletions wait until every row has been written.
             * Clearing a term set's leftovers as it is processed would
             * destroy a term dragged into a term set that comes later in the
             * list, taking its identity — and the school-year dates recorded
             * against it — with it.
             *
             * An empty kept list removes everything, which is what an
             * emptied screen means.
             */
            $school->terms()->whereNotIn('id', $keptTerms)->delete();

            // Through the model, so any term still under a removed term set
            // goes with it.
            $school->termSets()->whereNotIn('id', $keptTermSets)->get()
                ->each(fn (TermSet $termSet) => $termSet->delete());
        });
    }

    /**
     * @param  array{id: int|null, name: string, terms: list<array{id: int|null, name: string}>}  $input
     */
    private function upsert(School $school, array $input, int $position): TermSet
    {
        /*
         * Looked up through the school, so an id belonging to another school
         * finds nothing and becomes a new row here rather than quietly
         * editing somebody else's.
         */
        $termSet = $input['id'] === null
            ? null
            : $school->termSets()->find($input['id']);

        if ($termSet === null) {
            return $school->termSets()->create([
                'school_id' => $school->id,
                'name' => $input['name'],
                'position' => $position,
            ]);
        }

        $termSet->update(['name' => $input['name'], 'position' => $position]);

        return $termSet;
    }

    /**
     * @param  list<array{id: int|null, name: string}>  $terms
     * @return list<int> the ids that survived, for the caller to keep
     */
    private function syncTerms(School $school, TermSet $termSet, array $terms): array
    {
        $kept = [];

        foreach ($terms as $position => $input) {
            // Found across the school, not within this term set, so a term
            // dragged from one set to another keeps its identity.
            $term = $input['id'] === null ? null : $school->terms()->find($input['id']);

            if ($term === null) {
                $term = $termSet->terms()->create([
                    'school_id' => $school->id,
                    'name' => $input['name'],
                    'position' => $position,
                ]);
            } else {
                $term->update([
                    'term_set_id' => $termSet->id,
                    'name' => $input['name'],
                    'position' => $position,
                ]);
            }

            $kept[] = $term->id;
        }

        return $kept;
    }
}
