<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Which of the school's payment methods the money came through: "BDO
 * Savings", "GCash". Empty for cash, which needs no method.
 *
 * The name is a copy, like the category's, so a method renamed or taken off
 * Payment Settings later never rewrites a payment already made.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->foreignId('payment_instruction_method_id')->nullable()->after('category_name')
                ->constrained()->nullOnDelete();
            $table->string('method_name')->nullable()->after('payment_instruction_method_id');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('payment_instruction_method_id');
            $table->dropColumn('method_name');
        });
    }
};
