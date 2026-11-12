<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * When the school was given its ready-made Cash payment plan, or was found
 * to have plans of its own already. Set once, so a school that removes Cash
 * is not handed it again the next time Payment plans opens.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->timestamp('starter_plan_added_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->dropColumn('starter_plan_added_at');
        });
    }
};
