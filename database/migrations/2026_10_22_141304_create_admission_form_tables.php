<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Each school's admission form: its groups, and the fields in them.
 *
 * Stored per school rather than written into the page, because schools ask
 * different things and the form builder (SV-020) lets each one change its
 * own. Every school starts from the same default form; see
 * App\Admission\DefaultAdmissionForm.
 *
 * The public form is drawn from these rows and the server checks answers
 * against them, so a field turned off or made required here changes both at
 * once.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admission_form_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('key');
            $table->string('label');
            $table->unsignedInteger('position');
            $table->timestamps();

            $table->unique(['school_id', 'key']);
        });

        Schema::create('admission_form_fields', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('admission_form_group_id')->constrained()->cascadeOnDelete();

            // What the answer is stored under. Never reused within a school,
            // so an old answer never attaches to a new field.
            $table->string('key');
            $table->string('label');
            $table->string('type');
            $table->json('options')->nullable();
            $table->text('help_text')->nullable();
            $table->string('width')->default('full');
            $table->unsignedInteger('position');

            // A system field is always on and always required.
            $table->boolean('is_system')->default(false);
            $table->boolean('is_required')->default(false);
            $table->boolean('is_enabled')->default(true);

            // Shown only when another field has a given value. Edited by SV-020.
            $table->json('show_if')->nullable();

            $table->timestamps();

            $table->unique(['school_id', 'key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admission_form_fields');
        Schema::dropIfExists('admission_form_groups');
    }
};
