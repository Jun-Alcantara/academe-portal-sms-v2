<?php

namespace App\Setup;

use App\Models\School;
use App\Models\SetupTemplate;
use App\Models\TemplateLevelCategory;
use App\Models\TemplateTermSet;
use App\Models\TermSet;
use Illuminate\Support\Facades\DB;

/**
 * Puts a ready-made setup into a school — by copying it, never by pointing at
 * it.
 *
 * Copying is the whole design. It is what lets a school rename, reorder and
 * remove anything afterwards without the template objecting, and what stops
 * the Super Admin fixing a typo in a template from reaching into a school
 * that used it months ago. A foreign key to the template would break both.
 */
class SetupTemplateCopier
{
    /**
     * Give the school this template's terms and grade levels, replacing
     * whatever is already there. A null template means starting from
     * scratch: everything is cleared and nothing is put back.
     *
     * Everything in one transaction, because a school left holding half a
     * template is a school nobody can finish setting up.
     */
    public function applyTo(School $school, ?SetupTemplate $template): void
    {
        DB::transaction(function () use ($school, $template) {
            $this->clear($school);

            $school->update(['setup_template_id' => $template?->id]);

            if ($template !== null) {
                $this->copy($school, $template);
            }
        });
    }

    /**
     * Whether applying this choice would actually change anything.
     *
     * Re-opening step two and pressing on with the same answer must not
     * quietly rebuild a school that has since been edited by hand.
     */
    public function isAlreadyApplied(School $school, ?SetupTemplate $template): bool
    {
        return $school->setup_template_id === $template?->id;
    }

    /**
     * Everything a school's terms and grade levels reach.
     *
     * Deliberately destructive and deliberately wide: sections hang off grade
     * levels and term dates hang off terms, so replacing the starting point
     * takes those with it. The screen warns before calling this.
     */
    private function clear(School $school): void
    {
        // Categories first: grade levels, and the sections under them, go
        // with them. Term sets second, taking their terms and the school
        // year dates recorded against those terms.
        $school->levelCategories()->each(fn ($category) => $category->delete());
        $school->termSets()->each(fn ($termSet) => $termSet->delete());
    }

    private function copy(School $school, SetupTemplate $template): void
    {
        $template->load(['termSets.terms', 'levelCategories.gradeLevels']);

        /** @var array<int, TermSet> $termSets keyed by the template term set it came from */
        $termSets = [];

        foreach ($template->termSets as $templateTermSet) {
            $termSets[$templateTermSet->id] = $this->copyTermSet($school, $templateTermSet);
        }

        foreach ($template->levelCategories as $templateCategory) {
            $this->copyCategory($school, $templateCategory, $termSets[$templateCategory->template_term_set_id]);
        }
    }

    private function copyTermSet(School $school, TemplateTermSet $templateTermSet): TermSet
    {
        $termSet = $school->termSets()->create([
            'school_id' => $school->id,
            'name' => $templateTermSet->name,
            'position' => $templateTermSet->position,
        ]);

        foreach ($templateTermSet->terms as $templateTerm) {
            $termSet->terms()->create([
                'school_id' => $school->id,
                'name' => $templateTerm->name,
                'position' => $templateTerm->position,
            ]);
        }

        return $termSet;
    }

    private function copyCategory(School $school, TemplateLevelCategory $templateCategory, TermSet $termSet): void
    {
        $category = $school->levelCategories()->create([
            'school_id' => $school->id,
            'term_set_id' => $termSet->id,
            'name' => $templateCategory->name,
            'position' => $templateCategory->position,
        ]);

        foreach ($templateCategory->gradeLevels as $templateLevel) {
            $category->gradeLevels()->create([
                'school_id' => $school->id,
                'name' => $templateLevel->name,
                'position' => $templateLevel->position,
            ]);
        }
    }
}
