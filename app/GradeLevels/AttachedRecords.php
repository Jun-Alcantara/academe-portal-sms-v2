<?php

namespace App\GradeLevels;

use App\Models\FeeSchedule;
use App\Models\SchoolYear;
use App\Models\Section;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/**
 * What hangs off each grade level in the running and upcoming years: its
 * sections and its price lists.
 *
 * Archiving keeps all of it exactly as it is, and the Grade levels screen
 * says how much that is before anyone confirms, as removing a fee item does.
 * Counted once for the whole school, two queries, rather than once per row.
 */
class AttachedRecords
{
    /**
     * @param  list<SchoolYear>  $years
     * @param  array<int, array<int, int>>  $sections  by school year id, then grade level id
     * @param  array<int, array<int, int>>  $priceLists  by school year id, then grade level id
     */
    private function __construct(
        private readonly array $years,
        private readonly array $sections,
        private readonly array $priceLists,
    ) {}

    /**
     * @param  list<SchoolYear>  $years  the years worth telling the school about
     */
    public static function in(array $years): self
    {
        $yearIds = array_map(fn (SchoolYear $year) => $year->id, $years);

        return new self(
            $years,
            self::counted(Section::query(), $yearIds),
            self::counted(FeeSchedule::query(), $yearIds),
        );
    }

    /**
     * What stays attached to these levels, ready to read out:
     * "3 sections in 2026-2027".
     *
     * @param  list<int>  $levelIds
     * @return list<string>
     */
    public function describe(array $levelIds): array
    {
        $said = [];

        foreach ($this->years as $year) {
            $sections = $this->total($this->sections, $year, $levelIds);
            $priceLists = $this->total($this->priceLists, $year, $levelIds);

            if ($sections > 0) {
                $said[] = $sections.' '.Str::plural('section', $sections)." in {$year->name}";
            }

            if ($priceLists > 0) {
                $said[] = $priceLists.' '.Str::plural('price list', $priceLists)." in {$year->name}";
            }
        }

        return $said;
    }

    /**
     * Whether a year has anything under these levels at all.
     *
     * @param  list<int>  $levelIds
     */
    public function anyIn(SchoolYear $year, array $levelIds): bool
    {
        return $this->total($this->sections, $year, $levelIds) + $this->total($this->priceLists, $year, $levelIds) > 0;
    }

    /**
     * @param  Builder<Section>|Builder<FeeSchedule>  $query
     * @param  list<int>  $yearIds
     * @return array<int, array<int, int>>
     */
    private static function counted(Builder $query, array $yearIds): array
    {
        $counts = [];

        $query->whereIn('school_year_id', $yearIds)
            ->selectRaw('school_year_id, grade_level_id, count(*) as total')
            ->groupBy('school_year_id', 'grade_level_id')
            ->toBase()
            ->get()
            ->each(function (object $row) use (&$counts) {
                $counts[(int) $row->school_year_id][(int) $row->grade_level_id] = (int) $row->total;
            });

        return $counts;
    }

    /**
     * @param  array<int, array<int, int>>  $counts
     * @param  list<int>  $levelIds
     */
    private function total(array $counts, SchoolYear $year, array $levelIds): int
    {
        return array_sum(array_intersect_key($counts[$year->id] ?? [], array_flip($levelIds)));
    }
}
