<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Three facts the School Admin's "Getting started" list ticks itself from,
 * which nothing else in the school's records can say.
 *
 * - Payment settings saved: a school on the Academe Portal page looks the
 *   same whether someone chose it or nobody has opened the screen yet, so
 *   only a record of the save can tell the two apart.
 * - Admission form saved: the same for a form left exactly as it came.
 * - Sections skipped: a school year with no sections may be one whose
 *   school skipped the step, or one that simply has none yet. Only a
 *   school that skipped is reminded.
 *
 * Timestamps rather than flags, so they also say when.
 *
 * Schools that already saved are worked out from what the save left
 * behind, so the list does not ask them to do it again: their own payment
 * instructions, or a question or group added to, or taken off, the
 * admission form. Nothing can tell whether a school skipped sections, so
 * no existing school is reminded about them.
 *
 * Written with the query builder, not the models, so it keeps working
 * however the models change later.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->timestamp('payment_settings_saved_at')->nullable();
            $table->timestamp('admission_form_saved_at')->nullable();
            $table->timestamp('sections_skipped_at')->nullable();
        });

        DB::table('schools')
            ->where('payment_mode', 'instructions')
            ->update(['payment_settings_saved_at' => DB::raw('updated_at')]);

        DB::table('schools')
            ->where(fn (Builder $schools) => $schools
                ->whereExists(fn (Builder $fields) => $this->changedByASave($fields, 'admission_form_fields'))
                ->orWhereExists(fn (Builder $groups) => $this->changedByASave($groups, 'admission_form_groups')))
            ->update(['admission_form_saved_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->dropColumn(['payment_settings_saved_at', 'admission_form_saved_at', 'sections_skipped_at']);
        });
    }

    /**
     * Rows of the school's form that only a save of the form can make: one
     * the school added, or one it took away.
     */
    private function changedByASave(Builder $query, string $table): void
    {
        $query->select(DB::raw(1))
            ->from($table)
            ->whereColumn("{$table}.school_id", 'schools.id')
            ->where(fn (Builder $rows) => $rows
                ->where("{$table}.is_custom", true)
                ->orWhereNotNull("{$table}.removed_at"));
    }
};
