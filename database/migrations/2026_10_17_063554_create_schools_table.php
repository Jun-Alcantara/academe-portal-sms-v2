<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * One row per school. This is the team key every other school-owned table
 * hangs off, and the thing a request's subdomain is resolved to.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schools', function (Blueprint $table) {
            $table->id();

            /*
             * The short part of the school's web address, e.g. "mpnhs" in
             * mpnhs.academeportal.com. Unique, and never changed once set:
             * it is how every request finds its school.
             */
            $table->string('subdomain')->unique();

            $table->string('name');

            /*
             * A short code the school picks, e.g. "SJ", used in student
             * numbers. Deliberately NOT unique — two schools may use the same
             * code, because a student number is only ever used inside its own
             * school. Do not add a unique index here.
             */
            $table->string('prefix');

            /*
             * Where the logo sits on the public disk. Required at creation,
             * so this is never null for a school that exists.
             */
            $table->string('logo_path');

            $table->string('status')->default('pending_setup');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schools');
    }
};
