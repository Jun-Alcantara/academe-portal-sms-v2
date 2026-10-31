<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Extra charges: things charged to a student during the year rather than
 * at enrollment, such as a second uniform or a field trip (SV-045).
 *
 * They live with the enrollment charges, so everything that reads what a
 * student owes (the counter, the payment status, cancelling an enrollment)
 * counts them without being told. These columns are what tells them apart:
 *
 * - is_extra marks one. Discounts never reach it.
 * - quantity: "Uniform (Medium) × 2".
 * - original_price_centavos is what the fee setup suggested, when it
 *   suggested anything; price_centavos is what was charged. When the two
 *   differ, price_reason says why.
 * - added_by is who charged it; created_at is when.
 * - bulk_charge_id is the bulk charge it came from, once per student.
 * - A charge added by mistake is removed, not deleted: removed_at, by whom
 *   and why, with its installment brought to nothing so it is no longer owed.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_charges', function (Blueprint $table) {
            $table->boolean('is_extra')->default(false)->after('paid_upon_enrollment');
            $table->unsignedSmallInteger('quantity')->default(1)->after('is_extra');
            $table->unsignedInteger('original_price_centavos')->nullable()->after('quantity');
            $table->string('price_reason')->nullable()->after('original_price_centavos');
            $table->foreignId('bulk_charge_id')->nullable()->after('price_reason')->constrained()->nullOnDelete();
            $table->foreignId('added_by')->nullable()->after('bulk_charge_id')->constrained('users')->nullOnDelete();
            $table->timestamp('removed_at')->nullable()->after('added_by');
            $table->foreignId('removed_by')->nullable()->after('removed_at')->constrained('users')->nullOnDelete();
            $table->string('removal_reason')->nullable()->after('removed_by');

            // A bulk charge reaches each student once.
            $table->unique(['bulk_charge_id', 'student_year_id']);
        });
    }

    public function down(): void
    {
        Schema::table('student_charges', function (Blueprint $table) {
            // The foreign key leans on the unique index, so it goes first.
            $table->dropForeign(['bulk_charge_id']);
            $table->dropUnique(['bulk_charge_id', 'student_year_id']);
            $table->dropColumn('bulk_charge_id');
            $table->dropConstrainedForeignId('added_by');
            $table->dropConstrainedForeignId('removed_by');
            $table->dropColumn(['is_extra', 'quantity', 'original_price_centavos', 'price_reason', 'removed_at', 'removal_reason']);
        });
    }
};
