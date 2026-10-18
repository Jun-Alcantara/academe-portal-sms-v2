<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * The schedule of fees: what one grade level pays for in one school year,
 * and how much.
 *
 * "Schedule of fees" is what Philippine schools already call this, and it
 * is the wording every screen uses. There are no dates in it despite the
 * name. It is a price list.
 *
 * THREE TABLES, because there are three different facts.
 *
 *   fee_schedules       this grade level, this year
 *   fee_schedule_items  the things this grade level pays for
 *   fee_schedule_prices what each of those costs on each payment plan
 *
 * The middle one is the one worth explaining. What a grade level is
 * charged for is a list the school writes, not every fee item with the
 * ones that do not apply left blank: Nursery simply has no PE Uniform,
 * rather than having a PE Uniform row that is empty. Storing that list
 * means an item added before anybody has priced it still exists, which it
 * would not if a row were only implied by having a price.
 *
 * MONEY IS WHOLE CENTAVOS, the same as fee_item_options. See the fee setup
 * migration for why.
 *
 * NO TOTALS ARE STORED. A plan's total is worked out from the prices every
 * time it is shown. A stored total is wrong the moment a price under it
 * changes, and nothing warns you that it is.
 *
 * A MISSING PRICE IS NOT CHARGED, which is not the same as a price of
 * zero. A grade level may pay for Books on the monthly plan and not on
 * cash, and on a report "we do not charge this" and "we charge nothing for
 * this" are different sentences. So a blank is the absence of a price row,
 * exactly as a payment with no due date is the absence of a row in
 * school_year_plan_payments.
 */
return new class extends Migration
{
    public function up(): void
    {
        /*
         * One price list. It holds nothing but which grade level and which
         * year it is for.
         *
         * A row of its own rather than hanging everything off the year and
         * the level together, so the unique index can say the rule once:
         * one price list per grade level per school year, kept by the
         * database rather than by every writer remembering. Same trick as
         * active_for_school_id on school_years.
         */
        Schema::create('fee_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_year_id')->constrained()->cascadeOnDelete();
            $table->foreignId('grade_level_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['school_year_id', 'grade_level_id']);
        });

        /*
         * One thing this grade level pays for.
         *
         * Either a fee item on its own, or one option of a fee item. A fee
         * item with options already costs a different amount per option
         * (Uniform: Small, Medium, Large), and a student taking a Medium is
         * charged the Medium row, so an item with options joins a grade
         * level as a row per option. An item with no options joins as one
         * row, with fee_item_option_id null.
         *
         * fee_item_id is carried even when an option is named, although
         * the option knows its own item. Counting what would be disturbed
         * by removing a fee item is asked often and from several places,
         * and should not need a join to answer.
         */
        Schema::create('fee_schedule_items', function (Blueprint $table) {
            $table->id();

            // Carried rather than reached through the schedule, so the
            // global school scope can filter this table on its own.
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();

            $table->foreignId('fee_schedule_id')->constrained()->cascadeOnDelete();
            $table->foreignId('fee_item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('fee_item_option_id')->nullable()->constrained()->cascadeOnDelete();
            $table->timestamps();

            /*
             * On a grade level's list once, never twice. The option is
             * null for an item priced on its own, and MySQL counts two
             * nulls as different values, so a plain unique index over the
             * column would let the same item join twice. Folding null to 0
             * in a generated column gives the index something it can
             * compare. Nothing has id 0, so 0 cannot collide with a real
             * option.
             *
             * VIRTUAL, not stored, and the difference matters. MySQL will
             * not accept a foreign key with ON DELETE CASCADE on a column
             * that a *stored* generated column is built from. Writing
             * this one stored costs the cascade on fee_item_option_id
             * above, and removing an option would leave rows pointing at
             * nothing. A virtual column carries the unique index just as
             * well and leaves the cascade alone. SQLite, which the tests
             * run on, accepts either, so this only shows up against MySQL.
             */
            $table->unsignedBigInteger('option_key')
                ->virtualAs('coalesce(fee_item_option_id, 0)');

            $table->unique(
                ['fee_schedule_id', 'fee_item_id', 'option_key'],
                'fee_schedule_items_unique',
            );

            // Answers "what relies on this fee item" directly.
            $table->index(['school_id', 'fee_item_id']);
        });

        /*
         * What one of those things costs on one payment plan.
         *
         * No row means this grade level is not charged for it on that plan
         * at all, such as Books on the monthly plan but not for cash. The item is
         * still on the grade level's list; it simply has nothing against
         * that column.
         */
        Schema::create('fee_schedule_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('fee_schedule_item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payment_plan_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('price_centavos');
            $table->timestamps();

            // One price per cell, never two.
            $table->unique(['fee_schedule_item_id', 'payment_plan_id'], 'fee_schedule_prices_cell_unique');

            // Answers "what relies on this payment plan" directly.
            $table->index(['school_id', 'payment_plan_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fee_schedule_prices');
        Schema::dropIfExists('fee_schedule_items');
        Schema::dropIfExists('fee_schedules');
    }
};
