<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * A discount type the school removed while a student who already paid on a
 * fee it lowers still holds it. It is no longer offered, but it stays, so
 * that student's fees keep working it out.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('discount_types', function (Blueprint $table) {
            $table->timestamp('hidden_at')->nullable()->after('position');
        });
    }

    public function down(): void
    {
        Schema::table('discount_types', function (Blueprint $table) {
            $table->dropColumn('hidden_at');
        });
    }
};
