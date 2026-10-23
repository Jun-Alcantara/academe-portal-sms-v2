<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Questions a school adds to its own admission form, and what becomes of
 * them when it takes one away.
 *
 * A question the school added can be removed; one from the default form can
 * only be turned off. A removed question is marked, never deleted, so past
 * applications that answered it can still show the answer under its label,
 * and its key is never handed to a new question.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admission_form_fields', function (Blueprint $table) {
            $table->boolean('is_custom')->default(false)->after('is_system');
            $table->timestamp('removed_at')->nullable()->after('show_if');
        });
    }

    public function down(): void
    {
        Schema::table('admission_form_fields', function (Blueprint $table) {
            $table->dropColumn(['is_custom', 'removed_at']);
        });
    }
};
