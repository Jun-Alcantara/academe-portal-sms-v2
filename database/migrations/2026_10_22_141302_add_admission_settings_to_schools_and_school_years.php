<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * The school's own admission settings, and whether each school year is
 * taking applications.
 *
 * Admission is per school year, and every year starts closed. Opening one is
 * refused until its prices and due dates are complete; see
 * App\Admission\AdmissionReadiness. Closing a year closes its admission.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            // Shown on the form when set. Empty shows nothing.
            $table->text('admission_privacy_text')->nullable()->after('setup_template_id');

            // On: the parent picks a payment plan on the form. Off: staff pick it at enrollment.
            $table->boolean('admission_parents_pick_plan')->default(true)->after('admission_privacy_text');
        });

        Schema::table('school_years', function (Blueprint $table) {
            $table->boolean('admission_open')->default(false)->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('school_years', function (Blueprint $table) {
            $table->dropColumn('admission_open');
        });

        Schema::table('schools', function (Blueprint $table) {
            $table->dropColumn(['admission_privacy_text', 'admission_parents_pick_plan']);
        });
    }
};
