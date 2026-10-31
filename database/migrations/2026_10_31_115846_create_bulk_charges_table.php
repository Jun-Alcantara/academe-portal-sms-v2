<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * One charge given to many students at once: a field trip for Grade 5, a
 * school ID for everyone. Each student it reaches gets a charge of their
 * own (student_charges.bulk_charge_id); this row is what staff open again
 * to see who has it and to add students who enrolled since.
 *
 * Who it is for is kept as chosen, the whole school or which grade levels
 * or sections, so opening it again lists the same group as it stands now.
 *
 * MONEY IS WHOLE CENTAVOS in unsigned integers, as everywhere else.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bulk_charges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_year_id')->constrained()->cascadeOnDelete();

            // Restricted: a fee item that has been charged is hidden, never deleted.
            $table->foreignId('fee_item_id')->constrained()->restrictOnDelete();
            $table->foreignId('fee_item_option_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('option_name')->nullable();

            $table->unsignedInteger('amount_centavos');
            $table->date('due_on');

            // "school", "grade_levels" or "sections", and the ids of the ones picked.
            $table->string('target_type', 20);
            $table->json('target_ids');

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bulk_charges');
    }
};
