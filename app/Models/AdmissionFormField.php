<?php

namespace App\Models;

use App\Enums\AdmissionFieldType;
use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One question on a school's admission form.
 *
 * A system field is always on and always required, whatever its flags say,
 * so a stray write can never switch one off. See isAsked and mustBeAnswered.
 *
 * A question the school added (is_custom) can be removed; it is marked
 * removed rather than deleted, so old answers keep their label. One from
 * the default form can only be turned off.
 */
#[Fillable([
    'school_id', 'admission_form_group_id', 'key', 'label', 'type', 'options', 'help_text',
    'width', 'position', 'is_system', 'is_custom', 'is_required', 'is_enabled', 'show_if', 'removed_at',
])]
class AdmissionFormField extends Model
{
    use BelongsToSchool;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => AdmissionFieldType::class,
            'options' => 'array',
            'show_if' => 'array',
            'is_system' => 'boolean',
            'is_custom' => 'boolean',
            'removed_at' => 'datetime',
            'is_required' => 'boolean',
            'is_enabled' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<AdmissionFormGroup, $this>
     */
    public function group(): BelongsTo
    {
        return $this->belongsTo(AdmissionFormGroup::class, 'admission_form_group_id');
    }

    /** Whether the form asks this at all. */
    public function isAsked(): bool
    {
        return $this->is_system || $this->is_enabled;
    }

    /** Whether an answer must be given. */
    public function mustBeAnswered(): bool
    {
        return $this->is_system || $this->is_required;
    }
}
