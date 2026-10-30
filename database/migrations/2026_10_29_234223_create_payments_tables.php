<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Money a family paid, as the cashier recorded it, and which installments
 * it went to.
 *
 * A payment is never edited or deleted. Voiding one gives back what it paid
 * and keeps the row, with who voided it and why, so its invoice no. stays taken.
 *
 * A line keeps a copy of what it paid for. Once a payment is voided, its
 * student's enrollment may be cancelled, which takes the installments with
 * it; the voided payment still reads as what it was.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained();
            $table->foreignId('payment_category_id')->constrained();
            $table->string('category_name', 60);
            $table->string('or_number', 50);
            $table->string('reference_number', 100)->nullable();
            $table->unsignedInteger('amount_centavos');
            $table->date('paid_on');
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('voided_at')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('void_reason')->nullable();
            $table->timestamps();

            // Voided payments included: a cancelled receipt's number is never given out again.
            $table->unique(['school_id', 'or_number']);
            $table->index(['school_id', 'paid_on']);
        });

        Schema::create('payment_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_installment_id')->nullable()->constrained()->nullOnDelete();
            // "Tuition · Q1 (2026-2027)", as it read when paid.
            $table->string('label');
            $table->unsignedInteger('amount_centavos');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_lines');
        Schema::dropIfExists('payments');
    }
};
