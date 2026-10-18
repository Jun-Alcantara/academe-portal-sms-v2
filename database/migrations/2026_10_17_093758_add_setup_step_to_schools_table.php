<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * How far through setup a school admin has got.
 *
 * This cannot be worked out from the data alone. "Chose to start from
 * scratch" and "has not reached the template step" both look exactly like an
 * empty school, and "skipped sections" looks exactly like "has not done
 * sections yet". The furthest step actually completed is therefore recorded
 * rather than inferred.
 *
 * Null means nothing has been completed, so the admin starts at step one.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->string('setup_step')->nullable()->after('status');

            /*
             * Which ready-made setup the school started from, kept so that
             * re-opening step two shows the choice already made and so that
             * re-submitting the same one is a no-op rather than a rebuild.
             *
             * Null covers two different things, told apart by setup_step:
             * "has not chosen yet", and "chose to start from scratch". Not a
             * cascade, because a template the Super Admin removes must leave the
             * schools that used it completely alone, which is the whole point
             * of copying rather than referencing.
             */
            $table->foreignId('setup_template_id')->nullable()->after('setup_step')
                ->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->dropConstrainedForeignId('setup_template_id');
            $table->dropColumn('setup_step');
        });
    }
};
