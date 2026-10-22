<?php

namespace App\GradeLevels;

/**
 * Works out where archived rows sit after the rows in use are reordered.
 *
 * The Grade levels screen only sees what is in use, so a save hands over a
 * new order with the archived rows missing from it. They still have a place,
 * because restoring one is meant to bring it back between the same
 * neighbours it had, so they are put back in, here, before positions are
 * written.
 *
 * Each archived row goes straight after the row that stood before it in the
 * stored order. A row that has since moved somewhere else (a level dragged
 * into another group) is no help, so the search goes further back. With
 * nothing left before it, the row goes to the top. The same rule places
 * archived levels inside a group and archived groups among groups.
 */
class KeepArchivedInPlace
{
    /**
     * @param  list<int>  $before  every row as stored, archived ones included
     * @param  list<int>  $after  the rows in use, in their new order
     * @param  list<int>  $archived  the rows of $before to keep in place
     * @return list<int> every row to keep, in its final order
     */
    public function place(array $before, array $after, array $archived): array
    {
        $placed = array_values($after);

        foreach ($before as $index => $id) {
            if (! in_array($id, $archived, true)) {
                continue;
            }

            /*
             * Walked in stored order, so an archived row earlier in the list
             * is already placed and counts as a neighbour, which keeps a run
             * of archived rows together.
             */
            $at = 0;

            for ($back = $index - 1; $back >= 0; $back--) {
                $found = array_search($before[$back], $placed, true);

                if ($found !== false) {
                    $at = $found + 1;

                    break;
                }
            }

            array_splice($placed, $at, 0, [$id]);
        }

        return $placed;
    }
}
