<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
 * "Applying for" becomes locked: only the four questions the system runs
 * on, in their default order, named "Applying for", first on the form.
 *
 * Every other question a school has in it (LRN, Highest Ed. Attainment,
 * and anything the school added there) moves to the top of Student
 * Information, in the order it had. Answers are kept by question key, so
 * old applications still show them. A saved draft is moved the same way.
 *
 * Written with the query builder, not the models, so it keeps working
 * however the models change later. Running it twice moves nothing more.
 */
return new class extends Migration
{
    private const LOCKED = 'system';

    private const STUDENT = 'student';

    /** The four, in the order they are asked. */
    private const SYSTEM_KEYS = ['academic_year_id', 'education_level_id', 'program_id', 'student_type'];

    private const LABEL = 'Applying for';

    public function up(): void
    {
        DB::transaction(function () {
            foreach (DB::table('admission_form_groups')->where('key', self::LOCKED)->get() as $locked) {
                $this->moveLive($locked);
            }

            foreach (DB::table('admission_form_drafts')->get() as $draft) {
                DB::table('admission_form_drafts')->where('id', $draft->id)->update([
                    'definition' => json_encode($this->moveDraft(json_decode($draft->definition, true))),
                ]);
            }
        });
    }

    public function down(): void
    {
        // Where each moved question used to sit is not kept, so this is not undone.
    }

    private function moveLive(object $locked): void
    {
        $student = DB::table('admission_form_groups')
            ->where('school_id', $locked->school_id)
            ->where('key', self::STUDENT)
            ->first();

        $fields = DB::table('admission_form_fields')
            ->where('admission_form_group_id', $locked->id)
            ->orderBy('position')
            ->orderBy('id')
            ->get();

        $moving = $fields->reject(fn (object $field) => in_array($field->key, self::SYSTEM_KEYS, true))->values();

        if ($student !== null && $moving->isNotEmpty()) {
            DB::table('admission_form_fields')
                ->where('admission_form_group_id', $student->id)
                ->increment('position', $moving->count());

            foreach ($moving as $position => $field) {
                DB::table('admission_form_fields')->where('id', $field->id)->update([
                    'admission_form_group_id' => $student->id,
                    'position' => $position,
                ]);
            }
        }

        foreach (self::SYSTEM_KEYS as $position => $key) {
            DB::table('admission_form_fields')
                ->where('admission_form_group_id', $locked->id)
                ->where('key', $key)
                ->update(['position' => $position]);
        }

        // First, then the school's own order for everything else.
        $others = DB::table('admission_form_groups')
            ->where('school_id', $locked->school_id)
            ->where('id', '!=', $locked->id)
            ->orderBy('position')
            ->orderBy('id')
            ->pluck('id');

        DB::table('admission_form_groups')->where('id', $locked->id)->update(['label' => self::LABEL, 'position' => 0]);

        foreach ($others as $index => $id) {
            DB::table('admission_form_groups')->where('id', $id)->update(['position' => $index + 1]);
        }
    }

    /**
     * @param  list<array<string, mixed>>  $groups
     * @return list<array<string, mixed>>
     */
    private function moveDraft(array $groups): array
    {
        $groups = collect($groups);
        $locked = $groups->firstWhere('key', self::LOCKED);

        if ($locked === null) {
            return $groups->values()->all();
        }

        $fields = collect($locked['fields']);
        $moving = $fields->reject(fn (array $field) => in_array($field['key'], self::SYSTEM_KEYS, true))->values()->all();
        $locked['label'] = self::LABEL;
        $locked['fields'] = collect(self::SYSTEM_KEYS)
            ->map(fn (string $key) => $fields->firstWhere('key', $key))
            ->filter()
            ->values()
            ->all();

        $rest = $groups->reject(fn (array $group) => $group['key'] === self::LOCKED)
            ->map(function (array $group) use ($moving) {
                if ($group['key'] === self::STUDENT) {
                    $group['fields'] = [...$moving, ...$group['fields']];
                }

                return $group;
            });

        return [$locked, ...$rest->values()->all()];
    }
};
