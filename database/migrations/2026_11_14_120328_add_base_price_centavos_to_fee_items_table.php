<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * What a fee item usually costs, before any grade level prices it.
 *
 * Only a starting point: adding the item to a grade level's price list
 * fills every plan with it, and the school edits from there. The price a
 * student is actually charged still lives on the schedule of fees.
 *
 * Null means the school has not given one, which is ordinary. Whole
 * centavos, like every other amount in SMS v2.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fee_items', function (Blueprint $table) {
            $table->unsignedInteger('base_price_centavos')->nullable()->after('name');
        });
    }

    public function down(): void
    {
        Schema::table('fee_items', function (Blueprint $table) {
            $table->dropColumn('base_price_centavos');
        });
    }
};
