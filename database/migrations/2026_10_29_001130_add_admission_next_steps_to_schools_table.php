<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * What the application status page tells a parent once the application is
 * approved. Each school writes its own, because what happens after approval
 * differs between schools. Empty shows the standard text; see
 * School::admissionNextSteps().
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->text('admission_next_steps')->nullable()->after('admission_parents_pick_plan');
        });
    }

    public function down(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->dropColumn('admission_next_steps');
        });
    }
};
