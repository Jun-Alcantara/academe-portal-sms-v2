<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Which term set each grade level group followed in each school year, written
 * down the moment the year starts.
 *
 * A group's term set can change once setup is over. Without this, that change
 * would reach back into the running year and every closed one, and the dates
 * they were taught on would no longer match the terms they say they had. An
 * upcoming year has no rows: it follows the groups as they are now.
 *
 * A row is kept for every group, even one with no term set, so a started year
 * with no rows at all means something went wrong rather than "no terms".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_year_level_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_year_id')->constrained()->cascadeOnDelete();
            $table->foreignId('level_category_id')->constrained()->cascadeOnDelete();
            $table->foreignId('term_set_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            /*
             * One record per group per year. Named by hand because the name
             * Laravel would give it is 68 characters, and MySQL refuses an
             * index name longer than 64.
             */
            $table->unique(['school_year_id', 'level_category_id'], 'school_year_group_term_set_unique');
        });

        /*
         * Every year already running or closed started with the groups as they
         * are today, because until now nothing could change a group's term set
         * after setup. Written with the query builder so this keeps working
         * whatever the models later become.
         */
        $now = now();

        DB::table('school_year_level_categories')->insertUsing(
            ['school_id', 'school_year_id', 'level_category_id', 'term_set_id', 'created_at', 'updated_at'],
            DB::table('school_years')
                ->join('level_categories', 'level_categories.school_id', '=', 'school_years.school_id')
                ->whereIn('school_years.status', ['active', 'closed'])
                ->select('school_years.school_id', 'school_years.id', 'level_categories.id', 'level_categories.term_set_id')
                ->selectRaw('?, ?', [$now, $now]),
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('school_year_level_categories');
    }
};
