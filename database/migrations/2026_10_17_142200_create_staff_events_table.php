<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * The history of a school's staff: who added whom, changed their roles,
 * deactivated or reactivated them, and when.
 *
 * Rows are only ever added. The actor is null when nobody inside the school
 * did it — a staff member accepting their own invite is the person and the
 * subject at once, and the system itself removing a role from everyone who
 * held it is recorded against whoever removed the role.
 *
 * Details are free-form because each kind of event wants different ones: the
 * roles before and after, the email an invite went to. Screens read them; no
 * query filters on them.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('subject_id')->constrained('users')->cascadeOnDelete();
            $table->string('action');
            $table->json('details')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['school_id', 'subject_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_events');
    }
};
