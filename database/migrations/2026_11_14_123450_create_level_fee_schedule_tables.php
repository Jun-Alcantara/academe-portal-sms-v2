<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * The fees an education level charges every one of its grade levels, such
 * as "all of Elementary pays Tuition, ₱20,000".
 *
 * The same three shapes as the grade level price lists (one list, the
 * things on it, what each costs on each plan) and for the same reasons.
 * See the schedule of fees migration.
 *
 * NOTHING READS THESE BUT THE SCHEDULE OF FEES SCREEN. Saving a row here
 * writes the same row into the list of every grade level in that
 * education level, and enrollment, admission and payments go on reading
 * those grade level lists exactly as before. A grade level may carry
 * extra rows of its own on top; the rows that came from here cannot be
 * changed on the grade level.
 *
 * Kept in tables of their own rather than as grade level lists with no
 * grade level, because every reader of those would then have to know to
 * skip them, and the one that forgot would charge a student for a list
 * that belongs to nobody.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('level_fee_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_year_id')->constrained()->cascadeOnDelete();
            $table->foreignId('level_category_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['school_year_id', 'level_category_id']);
        });

        Schema::create('level_fee_schedule_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('level_fee_schedule_id')->constrained()->cascadeOnDelete();
            $table->foreignId('fee_item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('fee_item_option_id')->nullable()->constrained()->cascadeOnDelete();
            $table->boolean('paid_upon_enrollment')->default(false);
            $table->timestamps();

            // Virtual, not stored, for the same reason as on
            // fee_schedule_items: a stored one would cost the cascade.
            $table->unsignedBigInteger('option_key')
                ->virtualAs('coalesce(fee_item_option_id, 0)');

            $table->unique(
                ['level_fee_schedule_id', 'fee_item_id', 'option_key'],
                'level_fee_schedule_items_unique',
            );
        });

        Schema::create('level_fee_schedule_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('level_fee_schedule_item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payment_plan_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('price_centavos');
            $table->timestamps();

            $table->unique(['level_fee_schedule_item_id', 'payment_plan_id'], 'level_fee_schedule_prices_cell_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('level_fee_schedule_prices');
        Schema::dropIfExists('level_fee_schedule_items');
        Schema::dropIfExists('level_fee_schedules');
    }
};
