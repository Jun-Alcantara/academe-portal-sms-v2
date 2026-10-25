<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * What an enrolled student owes for one school year, and the discounts
 * that brought it down.
 *
 * One charge per fee item the student pays for, copied from the schedule of
 * fees at enrollment, and one installment per charge per payment. Kept that
 * fine on purpose: payments, the statement of account and plan changes all
 * work on single items in single payments ("Q1: Tuition ₱5,000 + Books
 * ₱1,000"), never on one total.
 *
 * What a charge is called and costs is copied onto it rather than read from
 * the fee setup each time. The school will rename items and change prices
 * next year; this year's bill must still say what it said.
 *
 * MONEY IS WHOLE CENTAVOS in unsigned integers, as everywhere else.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_charges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_year_id')->constrained()->cascadeOnDelete();

            // Restricted: a fee item a student is charged for is hidden, never deleted.
            $table->foreignId('fee_item_id')->constrained()->restrictOnDelete();

            // The size charged, if the item comes in sizes. A size can be deleted outright, so the name is kept below.
            $table->foreignId('fee_item_option_id')->nullable()->constrained()->nullOnDelete();

            $table->string('name');
            $table->string('option_name')->nullable();

            // Before any discount. What is left after them is the sum of the installments.
            $table->unsignedInteger('price_centavos');

            // Due in full at enrollment rather than spread over the plan's payments.
            $table->boolean('paid_upon_enrollment')->default(false);

            $table->timestamps();
        });

        Schema::create('student_installments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_charge_id')->constrained()->cascadeOnDelete();

            // Which of the plan's payments this is. Null for a charge due at enrollment.
            $table->foreignId('plan_payment_id')->nullable()->constrained()->nullOnDelete();

            // Copied, so renaming a payment or moving its date never rewrites a bill already made.
            $table->string('name');
            $table->date('due_on');
            $table->unsignedSmallInteger('position');

            $table->unsignedInteger('amount_centavos');

            /*
             * What has been paid towards it. Nothing writes this yet: it is
             * here so the rules that depend on it (cancel only while nothing
             * is paid, a discount never changes what was paid) are already
             * checking the right column when recording payments arrives.
             */
            $table->unsignedInteger('paid_centavos')->default(0);

            $table->timestamps();

            $table->index(['student_charge_id', 'position']);
        });

        /*
         * A discount given to one student for one year. Its own row, so it can
         * be taken away again on its own. Removing it stamps it rather than
         * deleting it, so the history of who gave and took what stays.
         */
        Schema::create('student_discounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_year_id')->constrained()->cascadeOnDelete();

            // Null once the school removes the discount type itself. The name is kept below.
            $table->foreignId('discount_type_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');

            $table->foreignId('given_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('given_at');
            $table->foreignId('removed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('removed_at')->nullable();

            $table->timestamps();
        });

        /*
         * What one discount took off one charge. Written by ApplyDiscounts'
         * answer, never worked out anywhere else, and kept after the
         * discount is removed as the record of what it had taken.
         */
        Schema::create('student_charge_discounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_charge_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_discount_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('amount_centavos');
            $table->timestamps();

            // Named by hand: the name Laravel would build is longer than MySQL allows.
            $table->unique(['student_charge_id', 'student_discount_id'], 'student_charge_discounts_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_charge_discounts');
        Schema::dropIfExists('student_discounts');
        Schema::dropIfExists('student_installments');
        Schema::dropIfExists('student_charges');
    }
};
