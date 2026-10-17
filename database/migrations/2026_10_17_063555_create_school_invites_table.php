<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * An outstanding invitation for someone to create their account at a school.
 *
 * Only the school admin's invite is created here; inviting the rest of a
 * school's staff is its own piece of work and will reuse this table.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_invites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('email');

            /*
             * Only a hash of the link's token is kept, the same way a password
             * is. Anyone reading this table — a backup, a support query, a
             * leaked dump — still cannot use the invites in it.
             */
            $table->string('token_hash');

            $table->timestamp('expires_at');

            /*
             * Set the moment the invite is used, which is what stops a link
             * working a second time. Null means still outstanding.
             */
            $table->timestamp('accepted_at')->nullable();

            $table->timestamps();

            /*
             * Resending supersedes the previous invite rather than editing it,
             * so a school may have several rows and only the newest unused one
             * counts. Looked up by school and by token, so both are indexed.
             */
            $table->index(['school_id', 'accepted_at']);
            $table->index('token_hash');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_invites');
    }
};
