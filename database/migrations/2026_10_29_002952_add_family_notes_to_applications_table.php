<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * The note staff leave when they send an application back for changes or
 * put it on the waiting list, who left it and when, and when the family
 * last sent it again. Only the latest note is kept; each one replaces the
 * last.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->text('staff_note')->nullable()->after('decline_reason');
            $table->foreignId('staff_note_by')->nullable()->after('staff_note')->constrained('users')->nullOnDelete();
            $table->timestamp('staff_note_at')->nullable()->after('staff_note_by');
            $table->timestamp('resubmitted_at')->nullable()->after('staff_note_at');
        });
    }

    public function down(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->dropConstrainedForeignId('staff_note_by');
            $table->dropColumn(['staff_note', 'staff_note_at', 'resubmitted_at']);
        });
    }
};
