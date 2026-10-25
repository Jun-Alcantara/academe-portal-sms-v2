<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * The sizes the parent picked on the admission form, fee item id to size
 * (fee item option) id, such as which uniform. Staff start from them at
 * enrollment. Null where the school leaves the plan, and so the sizes, to
 * staff.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->json('sizes')->nullable()->after('payment_plan_id');
        });
    }

    public function down(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->dropColumn('sizes');
        });
    }
};
