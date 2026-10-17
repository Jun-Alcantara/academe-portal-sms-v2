<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Lets an invite be for a staff account that already exists.
 *
 * The school admin's invite comes first and makes its account when accepted,
 * so it points at nobody: user_id stays null. A staff invite points at the
 * account it was made for, which is how a school can have many invites out at
 * once and still replace just one person's link when it is resent.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('school_invites', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('school_id')->constrained()->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('school_invites', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
        });
    }
};
