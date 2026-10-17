<?php

namespace App\Tenancy;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Filters every query on a school-owned model down to the current school.
 *
 * This is a safety net, not the protection itself. Each screen still checks
 * what the person is allowed to do; this is what stops a forgotten `where`
 * from turning into one school reading another's records.
 */
class SchoolScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $current = app(CurrentSchool::class);

        if (! $current->isSet()) {
            return;
        }

        $builder->where($model->qualifyColumn('school_id'), $current->id());
    }
}
