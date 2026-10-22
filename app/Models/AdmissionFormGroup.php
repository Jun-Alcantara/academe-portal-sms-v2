<?php

namespace App\Models;

use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One group of a school's admission form, such as "Guardian Information".
 */
#[Fillable(['school_id', 'key', 'label', 'position'])]
class AdmissionFormGroup extends Model
{
    use BelongsToSchool;

    /**
     * @return HasMany<AdmissionFormField, $this>
     */
    public function fields(): HasMany
    {
        return $this->hasMany(AdmissionFormField::class)->orderBy('position')->orderBy('id');
    }
}
