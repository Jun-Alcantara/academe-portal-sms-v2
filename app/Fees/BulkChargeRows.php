<?php

namespace App\Fees;

use App\Models\BulkCharge;
use App\Models\GradeLevel;
use App\Models\Section;
use Illuminate\Support\Collection;

/**
 * A bulk charge as its screens show it: what was charged, for which year,
 * and who it was for in words ("Whole school", "Grade 5, Grade 6",
 * "Grade 5 · Rizal").
 *
 * The list and the bulk charge's own page read the same shape. Who it was
 * for is worked out for many bulk charges at once, so a long list costs two
 * lookups rather than two per row.
 *
 * Amounts go out in centavos; the screens turn them into pesos.
 */
class BulkChargeRows
{
    /** What a bulk charge needs loaded to be shown. */
    public const WITH = ['schoolYear', 'createdBy'];

    /**
     * Who each bulk charge was for, in words, by bulk charge id.
     *
     * Grade levels read in the school's teaching order, sections by their
     * grade level and then by name. One taken away since is left out of
     * the words rather than shown as a gap.
     *
     * @param  Collection<int, BulkCharge>  $bulks
     * @return array<int, string>
     */
    public function targets(Collection $bulks): array
    {
        $sectionIds = $this->idsFor($bulks, BulkCharge::FOR_SECTIONS);
        $sections = $sectionIds === [] ? collect() : Section::query()->whereKey($sectionIds)->get();

        // One lookup for every grade level named, directly or through a section, in teaching order.
        $levelIds = [...$this->idsFor($bulks, BulkCharge::FOR_GRADE_LEVELS), ...$sections->pluck('grade_level_id')];
        $levels = $levelIds === [] ? collect() : GradeLevel::query()->inTeachingOrder()->whereKey(array_unique($levelIds))->get();
        $order = $levels->pluck('id')->flip();
        $levels = $levels->keyBy('id');

        $sections = $sections
            ->each(fn (Section $section) => $section->setRelation('gradeLevel', $levels->get($section->grade_level_id)))
            ->sortBy([
                fn (Section $a, Section $b) => ($order[$a->grade_level_id] ?? PHP_INT_MAX) <=> ($order[$b->grade_level_id] ?? PHP_INT_MAX),
                fn (Section $a, Section $b) => strcasecmp($a->name, $b->name),
            ]);

        return $bulks->mapWithKeys(fn (BulkCharge $bulk) => [$bulk->id => match ($bulk->target_type) {
            BulkCharge::FOR_GRADE_LEVELS => $this->words($levels
                ->only($bulk->target_ids)
                ->map(fn (GradeLevel $level) => $level->name)),
            BulkCharge::FOR_SECTIONS => $this->words($sections
                ->whereIn('id', $bulk->target_ids)
                ->map(fn (Section $section) => $section->gradeLevel === null
                    ? $section->name
                    : "{$section->gradeLevel->name} · {$section->name}")),
            default => 'Whole school',
        }])->all();
    }

    /**
     * @return array{id: int, label: string, schoolYear: string, amount: int, dueOn: string, target: string, createdBy: string, createdOn: string}
     */
    public function summary(BulkCharge $bulk, string $target): array
    {
        return [
            'id' => $bulk->id,
            'label' => $bulk->label(),
            'schoolYear' => $bulk->schoolYear->name,
            'amount' => $bulk->amount_centavos,
            'dueOn' => $bulk->due_on->format('M j, Y'),
            'target' => $target,
            'createdBy' => $bulk->createdBy?->name ?? 'A former staff member',
            'createdOn' => $bulk->created_at->format('M j, Y'),
        ];
    }

    /**
     * Every grade level or section id the bulk charges of one kind point at.
     *
     * @param  Collection<int, BulkCharge>  $bulks
     * @return list<int>
     */
    private function idsFor(Collection $bulks, string $type): array
    {
        return $bulks->where('target_type', $type)->pluck('target_ids')->flatten()->unique()->values()->all();
    }

    /** @param  Collection<int, string>  $names */
    private function words(Collection $names): string
    {
        return $names->isEmpty() ? 'Groups since removed' : $names->implode(', ');
    }
}
