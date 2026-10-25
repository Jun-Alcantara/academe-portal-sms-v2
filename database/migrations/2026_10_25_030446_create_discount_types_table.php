<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * The discounts a school offers (Sibling discount, Academic scholar), each
 * either a percentage or a fixed sum off the fee items it names.
 *
 * Staff hand one out by picking it from this list, never by typing a name
 * and an amount, so the list is written once by the school.
 *
 * `position` is NOT cosmetic here, unlike on grade levels and terms. A
 * student with two discounts has them applied in this order, each on what
 * the one above it left, so moving a row changes what a family pays.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('discount_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('name');

            /*
             * Which kind of number `amount` is, kept beside it so nobody
             * reading the row has to guess. A percentage is in basis points
             * (5000 is 50%, 1250 is 12.5%); a fixed sum is in whole
             * centavos, like every other amount of money in the system.
             */
            $table->string('kind', 20);
            $table->unsignedInteger('amount');

            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            /*
             * No unique index on the name. The list is saved whole, so two
             * discounts swapping names in one save would trip it halfway
             * through; the request refuses duplicates instead.
             */
            $table->index(['school_id', 'position']);
        });

        /*
         * Which fee items a discount comes off. A fee item removed for good
         * takes its rows here with it; a hidden one stays, because students
         * already charged for it may still hold the discount.
         */
        Schema::create('discount_type_fee_item', function (Blueprint $table) {
            $table->foreignId('discount_type_id')->constrained()->cascadeOnDelete();
            $table->foreignId('fee_item_id')->constrained()->cascadeOnDelete();

            $table->primary(['discount_type_id', 'fee_item_id']);
        });

        Schema::table('schools', function (Blueprint $table) {
            /*
             * Whether a student may hold more than one discount at once.
             * The Super Admin's to change, never the school's; there is no
             * screen for it yet (SV-035), so every school starts with one.
             */
            $table->boolean('allows_multiple_discounts')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->dropColumn('allows_multiple_discounts');
        });

        Schema::dropIfExists('discount_type_fee_item');
        Schema::dropIfExists('discount_types');
    }
};
