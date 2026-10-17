<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Splits apart the two different things "accepted_at" was being used for.
 *
 * Resending an invite closed the previous one by stamping accepted_at on it,
 * the same column a real acceptance sets. The two then read identically, so
 * nothing downstream could tell "someone used this link" from "we replaced
 * it" — which is why the school list could never say whether a school admin
 * had actually signed up. Superseded invites now carry revoked_at instead,
 * and accepted_at means one thing only: a person used the link.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('school_invites', function (Blueprint $table) {
            $table->timestamp('revoked_at')->nullable()->after('accepted_at');

            // Both halves of "still outstanding" are read together on every
            // lookup, so the index that serves it covers both.
            $table->index(['school_id', 'revoked_at']);
        });
    }

    public function down(): void
    {
        Schema::table('school_invites', function (Blueprint $table) {
            $table->dropIndex(['school_id', 'revoked_at']);
            $table->dropColumn('revoked_at');
        });
    }
};
