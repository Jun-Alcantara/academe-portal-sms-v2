<?php

use App\Models\School;
use App\Staff\SchoolRoles;
use Illuminate\Database\Migrations\Migration;

/*
 * Writes the permission list, and gives every school that already exists the
 * ready-made roles a new school now gets when it is created.
 *
 * Done once, here, rather than on every deploy: run again later it would bring
 * back a ready-made role a school had deliberately removed. Permissions added
 * after this go in with `php artisan permissions:sync`, which only adds.
 */
return new class extends Migration
{
    public function up(): void
    {
        $roles = app(SchoolRoles::class);

        $roles->syncPermissions();

        School::query()->each(fn (School $school) => $roles->provision($school));
    }

    /**
     * Nothing to undo that is worth undoing: the roles may already be in use,
     * and the tables they live in are dropped by their own migration.
     */
    public function down(): void {}
};
