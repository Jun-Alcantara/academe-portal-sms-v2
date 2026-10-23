<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * When the parent ticked that they had read the school's privacy notice.
 *
 * A school with privacy text does not take an application without that
 * tick, so this is the school's record of consent. Null where the school
 * had no privacy text when the application was sent.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->timestamp('privacy_accepted_at')->nullable()->after('answers');
        });
    }

    public function down(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->dropColumn('privacy_accepted_at');
        });
    }
};
