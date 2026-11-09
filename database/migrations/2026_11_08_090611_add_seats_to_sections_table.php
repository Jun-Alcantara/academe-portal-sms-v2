<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * How many students a section is meant to hold.
 *
 * Nullable, because it is optional: a section with no number has no limit,
 * and every section made before this needs nothing filled in. Enrolling
 * into a full section warns but is still allowed, so nothing here enforces
 * it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sections', function (Blueprint $table) {
            $table->unsignedSmallInteger('seats')->nullable()->after('adviser_id');
        });
    }

    public function down(): void
    {
        Schema::table('sections', function (Blueprint $table) {
            $table->dropColumn('seats');
        });
    }
};
