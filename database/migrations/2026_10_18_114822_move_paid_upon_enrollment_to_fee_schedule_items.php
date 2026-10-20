<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * "Paid upon enrollment" moves from the fee item to a grade level's list.
 *
 * One tick for the whole school was too blunt. A school takes Kinder's
 * tuition in full at enrollment and splits Grade 7's across the year, and
 * a tick on the fee item could only say the same thing for both.
 *
 * Nothing is lost on the way. Every grade level that already lists an
 * item marked on the fee item gets the mark on its own row, so the screen
 * reads exactly as it did the moment before.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fee_schedule_items', function (Blueprint $table) {
            $table->boolean('paid_upon_enrollment')->default(false)->after('fee_item_option_id');
        });

        $marked = DB::table('fee_items')->where('paid_upon_enrollment', true)->pluck('id');

        DB::table('fee_schedule_items')
            ->whereIn('fee_item_id', $marked)
            ->update(['paid_upon_enrollment' => true]);

        Schema::table('fee_items', function (Blueprint $table) {
            $table->dropColumn('paid_upon_enrollment');
        });
    }

    /**
     * Back onto the fee item, marked wherever any grade level had it
     * marked. Lossy by nature, because one tick cannot hold what several did.
     */
    public function down(): void
    {
        Schema::table('fee_items', function (Blueprint $table) {
            $table->boolean('paid_upon_enrollment')->default(false)->after('name');
        });

        $marked = DB::table('fee_schedule_items')->where('paid_upon_enrollment', true)->pluck('fee_item_id');

        DB::table('fee_items')->whereIn('id', $marked)->update(['paid_upon_enrollment' => true]);

        Schema::table('fee_schedule_items', function (Blueprint $table) {
            $table->dropColumn('paid_upon_enrollment');
        });
    }
};
