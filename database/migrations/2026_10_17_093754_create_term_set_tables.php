<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * A school's term sets and the terms inside them.
 *
 * A term set is a named group of terms, such as "Quarters" holding Q1 to Q4, or
 * "Semesters" holding 1st Sem, 2nd Sem and Summer. It is set up once and
 * reused every school year.
 *
 * There are deliberately NO DATES here. A term's dates change every year
 * while its name does not, so the dates live on school_year_terms. Putting
 * starts_at on a term reads fine for the first year and is wrong for the
 * second.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('term_sets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->index(['school_id', 'position']);
        });

        Schema::create('terms', function (Blueprint $table) {
            $table->id();

            /*
             * Carried even though it is reachable through the term set, so
             * the global school scope can filter this table directly rather
             * than through a join it would have to know about.
             */
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();

            $table->foreignId('term_set_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->index(['term_set_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('terms');
        Schema::dropIfExists('term_sets');
    }
};
