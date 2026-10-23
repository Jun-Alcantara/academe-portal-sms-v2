<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Groups a school adds to its own admission form, and what becomes of them
 * when it takes one away.
 *
 * The standard groups can be renamed and reordered but never removed. A
 * group the school added can be; it is marked removed rather than deleted,
 * along with its questions, so old answers keep their labels and its key
 * is never handed out again.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admission_form_groups', function (Blueprint $table) {
            $table->boolean('is_custom')->default(false)->after('position');
            $table->timestamp('removed_at')->nullable()->after('is_custom');
        });
    }

    public function down(): void
    {
        Schema::table('admission_form_groups', function (Blueprint $table) {
            $table->dropColumn(['is_custom', 'removed_at']);
        });
    }
};
