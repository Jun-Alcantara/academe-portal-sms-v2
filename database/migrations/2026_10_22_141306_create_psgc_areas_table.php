<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Every region, province, city, municipality and barangay in the
 * Philippines, from the PSA's official PSGC list.
 *
 * Shared by every school and never written by one. Filled by
 * `php artisan psgc:import <file>` from the file the PSA publishes, and
 * refreshed the same way when the PSA updates it.
 *
 * `parent_code` is the nearest area above this one. `city_code` is set on
 * barangays, so a city's barangays can be listed in one query even where
 * they sit under a sub-municipality (Manila's districts).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('psgc_areas', function (Blueprint $table) {
            $table->char('code', 10)->primary();
            $table->string('name');
            $table->string('level', 10);
            $table->char('parent_code', 10)->nullable()->index();
            $table->char('city_code', 10)->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('psgc_areas');
    }
};
