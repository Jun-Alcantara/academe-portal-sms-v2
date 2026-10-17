<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * The ready-made school setups a school can start from, e.g. "PH K-12".
 *
 * These belong to no school. They are the Super Admin's, offered to every
 * school during setup, and their contents are COPIED into a school that picks
 * one — never referenced. That is what lets a school rename and rearrange
 * everything afterwards, and what stops an edit to a template disturbing a
 * school that already used it. Nothing here may use the BelongsToSchool
 * trait: its scope would hide every row from every school.
 *
 * The shape below mirrors the school-owned tables exactly, because copying is
 * a row-for-row translation and anything that drifts between the two makes
 * that copy lossy.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('setup_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('template_term_sets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('setup_template_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('template_terms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('template_term_set_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('template_level_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('setup_template_id')->constrained()->cascadeOnDelete();

            /*
             * Which of this template's term sets the category follows. Not
             * nullable: a template that ships with a category pointing at
             * nothing would hand the school an invalid setup to fix.
             */
            $table->foreignId('template_term_set_id')->constrained()->cascadeOnDelete();

            $table->string('name');
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('template_grade_levels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('template_level_category_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('template_grade_levels');
        Schema::dropIfExists('template_level_categories');
        Schema::dropIfExists('template_terms');
        Schema::dropIfExists('template_term_sets');
        Schema::dropIfExists('setup_templates');
    }
};
