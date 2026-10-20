<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * What a school charges for, and the ways those charges can be paid.
 *
 * Two lists everything else about fees is built on: the price list needs fee
 * items to be about, and a student's installments are built from a plan.
 *
 * Three shapes worth reading before changing anything here.
 *
 * NO DATES on a payment plan. A plan is named once and reused every year
 * while only its due dates change, so the dates live on
 * school_year_plan_payments, for the same reason term dates live on
 * school_year_terms rather than on a term.
 *
 * MONEY IS WHOLE CENTAVOS, in an unsigned integer column. PHP 500.50 is
 * 50050 here. This is the first money in SMS v2 and the convention every
 * later table follows: no decimal column, no float, anywhere.
 *
 * NOTHING IS DELETED out from under a price list or a student. A fee item or
 * plan something relies on is hidden instead: hidden_at is set, it stops
 * being offered when setting up anything new, and whatever already points at
 * it is untouched.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fee_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('name');

            /*
             * Paid in full at enrollment rather than split across a plan's
             * payments. One tick for the whole school: the same fee item is
             * never collected up front for one grade level and spread for
             * another.
             */
            $table->boolean('paid_upon_enrollment')->default(false);

            $table->unsignedInteger('position')->default(0);
            $table->timestamp('hidden_at')->nullable();
            $table->timestamps();

            /*
             * Two fee items at one school cannot share a name, but a hidden
             * one must not hold its name hostage, or a school that hides
             * "Books" can never have Books again. MySQL has no partial
             * index, so the rule is kept by a generated column that is the
             * name while the item is in use and null once it is hidden. Null
             * rows do not collide in a unique index, so any number of hidden
             * items may share a name. Same trick as active_for_school_id on
             * school_years.
             */
            $table->string('name_in_use')
                ->nullable()
                ->storedAs('case when hidden_at is null then name else null end');

            $table->unique(['school_id', 'name_in_use']);
            $table->index(['school_id', 'position']);
        });

        /*
         * The priced choices within one fee item, such as Uniform: Small 50000,
         * Medium 55000, Large 60000.
         *
         * A table rather than a JSON column on the fee item: charging one
         * student one specific option wants a foreign key pointing at the
         * option, which JSON cannot give.
         */
        Schema::create('fee_item_options', function (Blueprint $table) {
            $table->id();

            // Carried even though it is reachable through the fee item, so
            // the global school scope can filter this table directly rather
            // than through a join it would have to know about.
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();

            $table->foreignId('fee_item_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->unsignedBigInteger('price_centavos');
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->index(['fee_item_id', 'position']);
        });

        Schema::create('payment_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->unsignedInteger('position')->default(0);
            $table->timestamp('hidden_at')->nullable();
            $table->timestamps();

            // Same generated-column rule as fee_items above.
            $table->string('name_in_use')
                ->nullable()
                ->storedAs('case when hidden_at is null then name else null end');

            $table->unique(['school_id', 'name_in_use']);
            $table->index(['school_id', 'position']);
        });

        /*
         * One named payment inside a plan, e.g. "Q1". A name and a place in
         * the order, nothing else. When it falls due belongs to a school
         * year.
         *
         * Nothing here is special. "Upon enrollment" is simply the name
         * schools tend to give the first one; no rule requires it and it can
         * be renamed or removed like any other.
         */
        Schema::create('plan_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payment_plan_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->index(['payment_plan_id', 'position']);
        });

        /*
         * The day one payment of one plan falls due in one school year.
         *
         * A missing row is not an error: it is a due date nobody has filled
         * in yet, and the screen says the year is unfinished rather than
         * pretending otherwise.
         */
        Schema::create('school_year_plan_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_year_id')->constrained()->cascadeOnDelete();
            $table->foreignId('plan_payment_id')->constrained()->cascadeOnDelete();
            $table->date('due_on');
            $table->timestamps();

            // One due date per payment per year, never two.
            $table->unique(['school_year_id', 'plan_payment_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_year_plan_payments');
        Schema::dropIfExists('plan_payments');
        Schema::dropIfExists('payment_plans');
        Schema::dropIfExists('fee_item_options');
        Schema::dropIfExists('fee_items');
    }
};
