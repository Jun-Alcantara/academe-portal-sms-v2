<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * How a school groups what it charges for — Tuition, Miscellaneous, Other
 * fees, or whatever it actually says.
 *
 * A school's fee items run to tens or hundreds, and a flat list of that
 * length is not something anyone can read. The groups are the school's own:
 * Philippine assessment forms tend towards tuition / miscellaneous / other,
 * but no two schools word it the same way, so this is a list they write.
 *
 * A category is NOT hidden the way a fee item is. Nothing outside this
 * screen points at one — a price list names fee items, not groups — so
 * removing a category takes nothing with it. Its items simply become
 * ungrouped, and the school is told how many before it happens.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fee_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->unique(['school_id', 'name']);
            $table->index(['school_id', 'position']);
        });

        Schema::table('fee_items', function (Blueprint $table) {
            /*
             * Nullable, and null on delete. A category is optional: a school
             * with five fee items should not have to invent groups before it
             * can write the first one down, and those items sit together
             * under "Not grouped" until it wants otherwise.
             */
            $table->foreignId('fee_category_id')
                ->nullable()
                ->after('school_id')
                ->constrained()
                ->nullOnDelete();

            $table->index(['school_id', 'fee_category_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::table('fee_items', function (Blueprint $table) {
            $table->dropForeign(['fee_category_id']);
            $table->dropIndex(['school_id', 'fee_category_id', 'position']);
            $table->dropColumn('fee_category_id');
        });

        Schema::dropIfExists('fee_categories');
    }
};
