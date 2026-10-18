<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * What a staff account needs that a school admin's never did.
 *
 * A staff member's account exists from the moment they are invited, so their
 * roles can be set and changed before they have ever signed in. They choose
 * their own password when they accept, which means until then there is none:
 * the column becomes nullable, and a null password is what "invited, not yet
 * joined" looks like. Nothing can sign in with it, because there is nothing to match.
 *
 * Staff are never deleted, only deactivated, so their name stays on everything
 * they did. A timestamp rather than a flag: it says when, and the staff
 * history says who.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('password')->nullable()->change();
            $table->timestamp('deactivated_at')->nullable()->after('school_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('deactivated_at');
            $table->string('password')->nullable(false)->change();
        });
    }
};
