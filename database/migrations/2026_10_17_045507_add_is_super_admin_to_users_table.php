<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Super Admin is not a per-school role, so it does not live in the Spatie
 * tables. Those are scoped by team (one team = one school), and the pivot's
 * team key is part of its primary key and cannot be null, and an account that
 * belongs to no school has no team id to store. A flag on the account itself
 * says what the decisions document says: this person sits above every school.
 *
 * School staff roles stay in Spatie, per school, as planned.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_super_admin')->default(false)->after('password');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_super_admin');
        });
    }
};
