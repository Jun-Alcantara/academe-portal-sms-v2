<?php

namespace App\Models;

use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A school's admission form changes, saved aside without going live.
 *
 * Holds the whole form in the shape the builder edits (see AdmissionForm
 * ::picture), so saving it for real is the same write as saving straight
 * from the builder. One per school.
 */
#[Fillable(['school_id', 'definition', 'preview_token', 'saved_by'])]
class AdmissionFormDraft extends Model
{
    use BelongsToSchool;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['definition' => 'array'];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function savedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'saved_by');
    }
}
