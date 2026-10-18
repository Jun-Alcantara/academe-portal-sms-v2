<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Fee items are no longer arranged by hand.
 *
 * Dragging a list of three into a meaningful order is worth the effort.
 * Dragging a list of two hundred is not, because nobody can hold that order in
 * their head, and nobody else can tell it was chosen. What a long list
 * actually needs is to be findable, which is what the groups and the
 * search box are for.
 *
 * So items read A to Z inside their group, and the column that held a
 * hand-picked order goes with the feature. Fee GROUPS keep theirs: there
 * are a handful of them and the order they read in is a real decision:
 * tuition before miscellaneous, the way an assessment form is laid out.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fee_items', function (Blueprint $table) {
            $table->dropIndex(['school_id', 'fee_category_id', 'position']);
            $table->dropIndex(['school_id', 'position']);
            $table->dropColumn('position');

            $table->index(['school_id', 'fee_category_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::table('fee_items', function (Blueprint $table) {
            $table->dropIndex(['school_id', 'fee_category_id', 'name']);

            $table->unsignedInteger('position')->default(0)->after('paid_upon_enrollment');

            $table->index(['school_id', 'position']);
            $table->index(['school_id', 'fee_category_id', 'position']);
        });
    }
};
