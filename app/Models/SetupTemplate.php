<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A ready-made school setup a school can start from, e.g. "PH K-12".
 *
 * Belongs to no school and must never use BelongsToSchool: the scope would
 * hide every template from every school. What a school picks is COPIED into
 * it, so editing a template afterwards cannot disturb a school that used it.
 */
#[Fillable(['name', 'position'])]
class SetupTemplate extends Model
{
    use HasFactory;

    /**
     * @return HasMany<TemplateTermSet, $this>
     */
    public function termSets(): HasMany
    {
        return $this->hasMany(TemplateTermSet::class)->orderBy('position');
    }

    /**
     * @return HasMany<TemplateLevelCategory, $this>
     */
    public function levelCategories(): HasMany
    {
        return $this->hasMany(TemplateLevelCategory::class)->orderBy('position');
    }
}
