<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Payment plans are no longer arranged by hand, the same as fee items.
 *
 * They read A to Z instead. The payments INSIDE a plan keep their order —
 * "Upon enrollment, Q1, Q2, Q3" is a sequence, and shuffling it would
 * change what the plan means.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_plans', function (Blueprint $table) {
            $table->dropIndex(['school_id', 'position']);
            $table->dropColumn('position');

            $table->index(['school_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::table('payment_plans', function (Blueprint $table) {
            $table->dropIndex(['school_id', 'name']);
            $table->unsignedInteger('position')->default(0)->after('name');
            $table->index(['school_id', 'position']);
        });
    }
};
