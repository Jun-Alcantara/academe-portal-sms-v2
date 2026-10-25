<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * How a school takes payment: through Academe Portal's own payment page, or
 * by its own arrangements, written out for families to follow.
 *
 * The instructions, the accounts and the notification addresses only exist
 * while the school uses its own arrangements. Switching to the Academe
 * Portal page deletes them, rather than hiding them, so a school's bank
 * details never sit in the database unused.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->string('payment_mode', 30)->default('academe_portal');

            // Plain text with line breaks; settled on SV-012, no editor.
            $table->text('payment_instructions')->nullable();

            // A list of addresses, each validated as it came in.
            $table->json('payment_notification_emails')->nullable();
        });

        /*
         * Where a family sends money when the school takes it itself: a
         * bank account, an e-wallet. Not the cashier's list of how money
         * arrived at the counter, which is a separate list with different
         * fields (settled on SV-012).
         */
        Schema::create('payment_instruction_methods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('category', 30)->nullable();
            $table->string('account_number');
            $table->string('account_name');
            $table->string('qr_path')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->index(['school_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_instruction_methods');

        Schema::table('schools', function (Blueprint $table) {
            $table->dropColumn(['payment_mode', 'payment_instructions', 'payment_notification_emails']);
        });
    }
};
