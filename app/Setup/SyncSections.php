<?php

namespace App\Setup;

use App\Models\School;
use App\Models\SchoolYear;
use App\Models\Section;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Writes a school year's sections, as one picture rather than a row at a
 * time.
 *
 * Used by the Sections step of setup and by the sections screen afterwards:
 * the same job in two places, because a school that skipped the step has to
 * be able to do it later.
 *
 * The picture only covers grade levels still in use. A section under an
 * archived level is never created, moved, changed or removed here, so it
 * stays exactly as it was however the screen draws the year.
 *
 * That only holds while the picture was drawn from the levels in use now.
 * A section the picture leaves out is removed, so a page drawn while a
 * level was archived, and saved after it was restored, would remove that
 * level's sections for being missing. The sections screen therefore says
 * which levels it was drawn with, and a picture drawn with any others is
 * refused as out of date. The setup step does not say: nothing can be
 * archived or restored until setup is over.
 *
 * The same goes for a page left open while the year's sections changed
 * elsewhere, say in a second tab. Its picture would remove a section added
 * there, or undo a rename or an adviser picked there. So the screen also
 * sends the version of the sections it was drawn from, and a picture drawn
 * from any other version is refused as out of date.
 *
 * An adviser is written only when a row carries the adviser_id key. The
 * setup step never sends one, so its sections keep whatever they had.
 */
class SyncSections
{
    public const OUT_OF_DATE = 'This page is out of date. Reload it and make your change again.';

    /**
     * @param  list<array{id: int|null, grade_level_id: int, name: string, adviser_id?: int|null}>  $sections
     * @param  array<int, mixed>|null  $drawnWith  the grade level ids the page was drawn with, or null from the setup step
     * @param  string|null  $drawnFrom  the version of the sections the page was drawn from, or null from the setup step
     *
     * @throws ValidationException when the picture is out of date, or the database still finds two sections of one level sharing a name
     */
    public function sync(School $school, SchoolYear $schoolYear, array $sections, ?array $drawnWith = null, ?string $drawnFrom = null): void
    {
        try {
            DB::transaction(fn () => $this->write($school, $schoolYear, $sections, $drawnWith, $drawnFrom));
        } catch (UniqueConstraintViolationException) {
            /*
             * The requests already refuse a repeated name, compared the way
             * MySQL compares them (see SectionNameKey). This is the backstop
             * for a pair that comparison misses, so it reads as a message
             * rather than a failed page.
             */
            throw ValidationException::withMessages([
                'sections' => 'Two sections of one grade level would share a name. Give each its own name and save again.',
            ]);
        }
    }

    /**
     * Whether a page was drawn with exactly the grade levels in use now.
     * Compared as sorted lists, so a missing, extra or repeated id all
     * count as out of date.
     *
     * Asked by SaveSectionsRequest first, and again inside the write.
     *
     * @param  array<int, mixed>  $drawnWith
     */
    public function isCurrent(School $school, array $drawnWith): bool
    {
        return $this->sorted($this->levelsInUse($school)) === $this->sorted($drawnWith);
    }

    /**
     * A short fingerprint of every section the year has now: which ones,
     * under which grade level, by what name, with which adviser. Any change
     * to any of them gives a different version.
     *
     * Sections under archived levels count too. They cannot change, and
     * leaving them in means restoring a level does not change the version,
     * so a page redrawn after that refusal can still be saved.
     */
    public function version(SchoolYear $schoolYear): string
    {
        $rows = $schoolYear->sections()->orderBy('id')
            ->get(['id', 'grade_level_id', 'name', 'adviser_id'])
            ->map(fn (Section $section) => [
                (int) $section->id,
                (int) $section->grade_level_id,
                $section->name,
                $section->adviser_id === null ? null : (int) $section->adviser_id,
            ]);

        return sha1(json_encode($rows->all()));
    }

    /**
     * Looked up through the school, so a grade level belonging to another
     * school is never counted.
     *
     * @return list<int>
     */
    private function levelsInUse(School $school): array
    {
        return $school->gradeLevels()->inUse()->pluck('grade_levels.id')->map(fn ($id) => (int) $id)->all();
    }

    /**
     * Anything that is not an id becomes null, which no level in use matches.
     *
     * @param  array<int, mixed>  $ids
     * @return list<int|null>
     */
    private function sorted(array $ids): array
    {
        return collect($ids)->map(fn ($id) => is_numeric($id) ? (int) $id : null)->sort()->values()->all();
    }

    /**
     * @param  list<array{id: int|null, grade_level_id: int, name: string, adviser_id?: int|null}>  $sections
     * @param  array<int, mixed>|null  $drawnWith
     */
    private function write(School $school, SchoolYear $schoolYear, array $sections, ?array $drawnWith, ?string $drawnFrom): void
    {
        /*
         * The lock every archive and restore of a grade level takes (see
         * ArchiveGradeLevels), so one landing after the request was checked
         * waits, and is then caught by the same check made again here.
         */
        School::query()->whereKey($school->id)->lockForUpdate()->firstOrFail();

        /*
         * Read again under a lock, so a year closed after the request was
         * checked is refused here rather than written to.
         */
        $year = $school->schoolYears()->whereKey($schoolYear->id)->lockForUpdate()->firstOrFail();

        abort_unless($year->allowsChanges(), 403, 'A closed school year cannot be changed.');

        if ($drawnWith !== null && ! $this->isCurrent($school, $drawnWith)) {
            throw ValidationException::withMessages(['sections' => self::OUT_OF_DATE]);
        }

        // Asked again here, under the year's lock, for a save from another tab landing in between.
        if ($drawnFrom !== null && $drawnFrom !== $this->version($year)) {
            throw ValidationException::withMessages(['sections' => self::OUT_OF_DATE]);
        }

        /*
         * Looked up through the school, so a grade level or section id
         * belonging to another school finds nothing rather than being
         * written to.
         */
        $levelIds = $this->levelsInUse($school);
        $yearSections = $year->sections()->get()->keyBy('id');

        $updates = [];
        $creates = [];

        foreach ($sections as $input) {
            $id = $input['id'] === null ? null : (int) $input['id'];
            $section = $id === null ? null : $yearSections->get($id);
            $gradeLevelId = (int) $input['grade_level_id'];

            // A section under an archived level is left alone.
            if ($section !== null && ! in_array((int) $section->grade_level_id, $levelIds, true)) {
                continue;
            }

            // Nothing goes into an archived level, and a section aimed there stays where it is.
            if (! in_array($gradeLevelId, $levelIds, true)) {
                if ($section !== null) {
                    $updates[$section->id] = null;
                }

                continue;
            }

            $values = ['grade_level_id' => $gradeLevelId, 'name' => $input['name']];

            if (array_key_exists('adviser_id', $input)) {
                $values['adviser_id'] = $input['adviser_id'];
            }

            if ($section === null) {
                $creates[] = $values;
            } else {
                $updates[$section->id] = $values;
            }
        }

        /*
         * Removed first, so a name freed by a removal can be taken in the
         * same save. Scoped to this school year, so a past year's sections
         * are never touched by an edit to the current one, and to levels in
         * use, so a section the screen does not show is never removed for
         * being missing.
         *
         * A section with enrolled students must not be removable. There
         * are no students in the system yet, so there is nothing to
         * check against; the guard belongs here when there is.
         */
        $year->sections()
            ->whereIn('grade_level_id', $levelIds)
            ->whereNotIn('id', array_keys($updates))
            ->delete();

        $this->update($yearSections->all(), array_filter($updates));

        foreach ($creates as $values) {
            $year->sections()->create($values + ['school_id' => $school->id]);
        }
    }

    /**
     * Renamed in two passes, every changing section to a temporary name
     * first, so two sections can swap names without either ever holding
     * the other's name while it still has it.
     *
     * @param  array<int, Section>  $sections
     * @param  array<int, array<string, mixed>>  $values
     */
    private function update(array $sections, array $values): void
    {
        $changing = array_filter(
            $sections,
            fn (Section $section) => isset($values[$section->id])
                && ((int) $section->grade_level_id !== $values[$section->id]['grade_level_id']
                    || $section->name !== $values[$section->id]['name']),
        );

        foreach ($changing as $section) {
            $section->update(['name' => (string) Str::uuid()]);
        }

        foreach ($values as $id => $attributes) {
            $sections[$id]->update($attributes);
        }
    }
}
