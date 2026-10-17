<?php

namespace App\Console\Commands;

use App\Staff\SchoolRoles;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Writes any permission that is in the list but not yet in the database.
 *
 * Run on deploy whenever a feature has added permissions. It only adds, and
 * it never ticks anything onto a role a school already has — the decisions
 * document says a new permission starts off in existing roles, and each
 * school turns it on if it wants it.
 */
#[Signature('permissions:sync')]
#[Description('Add any new permissions from the permission list to the database')]
class SyncPermissions extends Command
{
    public function handle(SchoolRoles $roles): int
    {
        $roles->syncPermissions();

        $this->info('Permissions are up to date.');

        return self::SUCCESS;
    }
}
