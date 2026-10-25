<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * When this person put the dashboard's "Getting started" list away, or null
 * while it is showing.
 *
 * On the person, not the school: a school can have more than one School
 * Admin, and one of them tidying the list away must not take it from
 * another who still wants it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('getting_started_hidden_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('getting_started_hidden_at');
        });
    }
};
