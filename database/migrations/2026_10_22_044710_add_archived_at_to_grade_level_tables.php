<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Grade levels and their groups are archived, never deleted, once setup is
 * over.
 *
 * Sections, price lists and past school years all hang off a grade level, so
 * one that stops being taught keeps its row and gets a date instead. An
 * archived level is not offered for anything new and is skipped when working
 * out a student's next grade, while everything already pointing at it still
 * resolves.
 *
 * A group's date is kept apart from its levels' own dates. Archiving a group
 * sets only the group's, so restoring it brings back exactly what archiving
 * it took away, and a level archived on its own before stays archived.
 *
 * Positions are kept for archived rows too, so a restored row can go back to
 * its old place.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('level_categories', function (Blueprint $table) {
            $table->timestamp('archived_at')->nullable()->after('position');
        });

        Schema::table('grade_levels', function (Blueprint $table) {
            $table->timestamp('archived_at')->nullable()->after('position');
        });
    }

    public function down(): void
    {
        Schema::table('grade_levels', function (Blueprint $table) {
            $table->dropColumn('archived_at');
        });

        Schema::table('level_categories', function (Blueprint $table) {
            $table->dropColumn('archived_at');
        });
    }
};
