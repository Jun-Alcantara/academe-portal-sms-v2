<?php

namespace App\Models;

use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A file a parent attached to an admission form.
 *
 * Held (no application yet) from the moment it is uploaded until the form is
 * sent. Kept on the private disk, never at a public address: staff open it
 * through a link that expires. See ApplicationDocumentController.
 */
#[Fillable(['school_id', 'application_id', 'field_key', 'token', 'path', 'original_name', 'mime_type', 'size'])]
#[Hidden(['token', 'path'])]
class ApplicationDocument extends Model
{
    use BelongsToSchool;

    /** Where every file lives. Never the public disk. See config/filesystems.php. */
    public const DISK = 'documents';

    /** How long a held file waits for its form to be sent, in hours. */
    public const HELD_FOR_HOURS = 24;

    /**
     * @return BelongsTo<Application, $this>
     */
    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    /**
     * Files uploaded but not yet sent with an application.
     *
     * @param  Builder<self>  $query
     */
    public function scopeHeld(Builder $query): void
    {
        $query->whereNull('application_id');
    }
}
