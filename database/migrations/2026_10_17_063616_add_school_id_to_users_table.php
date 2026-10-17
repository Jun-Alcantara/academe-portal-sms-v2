<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Which school a staff account belongs to.
 *
 * Nullable, and deliberately so: two kinds of account belong to no school.
 * The Super Admin sits above every school, and a guardian is global — one
 * login that reaches their children wherever they study. Both are expected
 * to be null here, so this column can never be made required.
 *
 * One school per staff account is the rule from the decisions document.
 * Someone working at two schools needs two accounts with two emails, which
 * is also why the users.email unique index stays as it is.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('school_id')
                ->nullable()
                ->after('is_super_admin')
                ->constrained()
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['school_id']);
            $table->dropColumn('school_id');
        });
    }
};
