<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * A school's admission form changes, saved aside without going live.
 *
 * One per school at most. The whole form is kept as it was when saved, in
 * the same shape the builder edits, so the live form is never touched until
 * the draft is saved for real. The preview token is what its preview link
 * carries; it shows the draft to anyone holding the link, with sending
 * switched off, and the draft holds questions only, never anyone's answers.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admission_form_drafts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->unique()->constrained()->cascadeOnDelete();
            $table->json('definition');
            $table->string('preview_token', 64)->unique();
            $table->foreignId('saved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admission_form_drafts');
    }
};
