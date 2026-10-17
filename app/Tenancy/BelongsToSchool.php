<?php

namespace App\Tenancy;

use App\Models\School;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Marks a model as belonging to one school, and keeps it that way.
 *
 * Adds a global scope so every query is filtered to the current school, and
 * fills school_id in on create. Both halves matter: a scope that filters
 * reads but lets writes through unmarked is the quiet version of the same
 * leak, because the record is then invisible to everyone, including its owner.
 *
 * The scope is inert when no school is set — on the Super Admin's address,
 * in the console and in queued jobs — so those see every school, which is
 * what the Super Admin is for.
 */
trait BelongsToSchool
{
    public static function bootBelongsToSchool(): void
    {
        static::addGlobalScope(new SchoolScope);

        static::creating(function (self $model): void {
            if ($model->school_id === null) {
                $model->school_id = app(CurrentSchool::class)->id();
            }
        });
    }

    /**
     * @return BelongsTo<School, $this>
     */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }
}
