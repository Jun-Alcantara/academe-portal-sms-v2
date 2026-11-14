<?php

namespace App\Http\Requests\School;

use App\Models\SchoolYear;
use App\Sections\AdviserOptions;
use App\Sections\SectionNameKey;
use App\Setup\SyncSections;
use App\Tenancy\CurrentSchool;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * The Sections screen, saved as one picture of one school year.
 *
 * The shape is the setup step's (see UpdateSectionsRequest) and the
 * messages are worded the same way. What is extra here is that the year
 * is chosen, so it may be closed, and that grade levels can be archived:
 * the picture may only name levels in use, and only sections the screen
 * could have drawn. Advisers are chosen from the school's own staff.
 */
class SaveSectionsRequest extends FormRequest
{
    /**
     * A closed year is a record of what happened, so nothing writes to it.
     * SyncSections asks again under a lock, for a year that closes while
     * this request is on its way.
     */
    public function authorize(): Response
    {
        return $this->schoolYear()->allowsChanges()
            ? Response::allow()
            : Response::deny('A closed school year cannot be changed.');
    }

    /**
     * Sections may be empty: removing every section of a year is a thing a
     * school may mean to do.
     *
     * Grade levels and sections are both looked up through this school and
     * this year, so another school's id is refused like a made-up one. A
     * section under an archived level is refused too. The screen never
     * draws one in the editor, so a post that names it was not drawn by
     * the screen.
     *
     * The screen also says which grade levels it was drawn with, and which
     * version of the year's sections. Whether both are still current is
     * checked in after().
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $school = app(CurrentSchool::class)->getOrFail();
        $levelIds = $school->gradeLevels()->inUse()->pluck('grade_levels.id')->all();
        $sectionIds = $this->schoolYear()->sections()->whereIn('grade_level_id', $levelIds)->pluck('id')->all();

        return [
            'grade_level_ids' => ['present', 'array'],
            'grade_level_ids.*' => ['integer'],
            'sections_version' => ['required', 'string'],
            'sections' => ['present', 'array'],
            'sections.*.id' => ['present', 'nullable', 'integer', 'distinct', Rule::in($sectionIds)],
            'sections.*.grade_level_id' => ['required', 'integer', Rule::in($levelIds)],
            'sections.*.name' => ['required', 'string', 'max:255'],
            // Optional, so a post without it leaves advisers as they were. Who may be picked is checked in after().
            'sections.*.adviser_id' => ['sometimes', 'nullable', 'integer'],
            // Optional the same way. Blank means no limit.
            'sections.*.seats' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:999'],
        ];
    }

    /**
     * A page drawn while a grade level was archived, and saved after it was
     * restored, never held that level's sections, so its picture would
     * remove them for being missing. It is refused whole instead, under
     * sections so the screen shows it above the list. See SyncSections.
     *
     * Two sections of the same grade level cannot share a name, because the
     * pair is how staff tell one from the other on a list. Names that differ
     * only in case or accents count as the same, as they do in the database.
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $drawnWith = $this->input('grade_level_ids');

                // A list of the wrong shape has its own message from the rules.
                if (! is_array($drawnWith)) {
                    return;
                }

                if (! app(SyncSections::class)->isCurrent(app(CurrentSchool::class)->getOrFail(), $drawnWith)) {
                    $validator->errors()->add('sections', SyncSections::OUT_OF_DATE);
                }
            },
            /*
             * A page left open while the year's sections were saved from
             * somewhere else, such as a second tab, would undo that save:
             * a section added there is missing here, so it would be removed.
             */
            function (Validator $validator) {
                $drawnFrom = $this->input('sections_version');

                if (is_string($drawnFrom) && $drawnFrom !== app(SyncSections::class)->version($this->schoolYear())) {
                    $validator->errors()->add('sections', SyncSections::OUT_OF_DATE);
                }
            },
            function (Validator $validator) {
                $seen = [];

                foreach ((array) $this->input('sections', []) as $index => $section) {
                    // A row of the wrong shape has its own message from the rules.
                    if (! is_array($section) || ! is_string($section['name'] ?? null)
                        || ! (is_int($section['grade_level_id'] ?? null) || is_string($section['grade_level_id'] ?? null))) {
                        continue;
                    }

                    $key = SectionNameKey::for($section['grade_level_id'], $section['name']);

                    if (isset($seen[$key])) {
                        $validator->errors()->add(
                            "sections.{$index}.name",
                            'That grade level already has a section with this name.',
                        );
                    }

                    $seen[$key] = true;
                }
            },
            fn (Validator $validator) => $this->checkAdvisers($validator),
        ];
    }

    /**
     * An adviser must be someone of this school who has not been deactivated.
     * Staff are not scoped to a school on their own, so the list is the
     * school's own and another school's person is refused like a made-up id.
     *
     * A section may keep the adviser it already has, even one deactivated
     * since, so saving other changes to the year is not blocked by it. A
     * section with no adviser has nobody to keep, so whatever is posted for
     * it is checked as a new pick.
     */
    private function checkAdvisers(Validator $validator): void
    {
        $offered = array_column(AdviserOptions::for(app(CurrentSchool::class)->getOrFail()), 'id');
        $current = $this->schoolYear()->sections()->pluck('adviser_id', 'id');

        foreach ((array) $this->input('sections', []) as $index => $section) {
            $adviserId = is_array($section) ? ($section['adviser_id'] ?? null) : null;

            if (! is_numeric($adviserId)) {
                continue;
            }

            $sectionId = $section['id'] ?? null;
            $currentAdviser = is_numeric($sectionId) ? $current->get((int) $sectionId) : null;
            $keeps = $currentAdviser !== null && (int) $currentAdviser === (int) $adviserId;

            if (! $keeps && ! in_array((int) $adviserId, $offered, true)) {
                $validator->errors()->add(
                    "sections.{$index}.adviser_id",
                    'Choose an adviser from the people on your staff.',
                );
            }
        }
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'sections.*.name.required' => 'Give every section a name.',
            'sections.*.grade_level_id.required' => 'Say which grade level every section belongs to.',
            'sections.*.grade_level_id.in' => 'That grade level is no longer in use. Reload the page and make your change again.',
            'sections.*.id.in' => 'That section is no longer in this school year. Reload the page and make your change again.',
            'sections.*.id.distinct' => SyncSections::OUT_OF_DATE,
            'sections.*.seats.integer' => 'Seats must be a whole number.',
            'sections.*.seats.min' => 'A section needs at least 1 seat. Leave it blank for no limit.',
            'sections.*.seats.max' => 'That is more seats than a section can have. Use 999 or fewer.',
            'sections_version.required' => SyncSections::OUT_OF_DATE,
        ];
    }

    /** The year in the address, already found through this school. */
    private function schoolYear(): SchoolYear
    {
        return $this->route('schoolYear');
    }
}
