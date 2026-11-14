<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * When the School Admin last said the school's roles are right: pressing
 * "These roles work for us" on the Roles page, or creating, changing or
 * removing a role. The ready-made roles look the same whether someone has
 * looked at them or not, so only this date can tick "Check the roles" on
 * the Getting started list.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->timestamp('roles_checked_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->dropColumn('roles_checked_at');
        });
    }
};
