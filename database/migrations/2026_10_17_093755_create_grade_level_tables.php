<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * A school's grade level categories and the grade levels inside them.
 *
 * Shown to a school admin as "grade level groups"; called categories here and
 * everywhere else in the decisions document, which is what later work will
 * refer to.
 *
 * POSITION IS LOAD-BEARING. The order of categories, and of grade levels
 * within each category, is the only thing that decides a student's next grade
 * level — including across categories, so the level after the last Elementary
 * one is the first High School one, and the last in the whole order is where
 * students graduate. There is no separate "next level" column and there must
 * never be one.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('level_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();

            /*
             * Every grade level in the category follows this term set.
             * Nullable only so a category can be created before the admin has
             * said which terms it uses; setup refuses to move on while any is
             * still empty.
             */
            $table->foreignId('term_set_id')->nullable()->constrained()->nullOnDelete();

            $table->string('name');
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->index(['school_id', 'position']);
        });

        Schema::create('grade_levels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('level_category_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->index(['level_category_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grade_levels');
        Schema::dropIfExists('level_categories');
    }
};
