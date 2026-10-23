<?php

namespace App\Models;

use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One group of a school's admission form, such as "Guardian Information".
 *
 * The standard groups can be renamed and reordered. A group the school
 * added (is_custom) can also be removed; it is marked removed, never
 * deleted, so old answers keep their labels.
 */
#[Fillable(['school_id', 'key', 'label', 'position', 'is_custom', 'removed_at'])]
class AdmissionFormGroup extends Model
{
    use BelongsToSchool;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['is_custom' => 'boolean', 'removed_at' => 'datetime'];
    }

    /**
     * The group's questions, in order. Removed ones are left out: they are
     * kept only so old answers keep their label.
     *
     * @return HasMany<AdmissionFormField, $this>
     */
    public function fields(): HasMany
    {
        return $this->hasMany(AdmissionFormField::class)
            ->whereNull('removed_at')
            ->orderBy('position')
            ->orderBy('id');
    }
}
