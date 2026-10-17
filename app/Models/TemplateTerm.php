<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A term inside a ready-made setup's term set. The template twin of Term. */
#[Fillable(['template_term_set_id', 'name', 'position'])]
class TemplateTerm extends Model
{
    use HasFactory;

    /**
     * @return BelongsTo<TemplateTermSet, $this>
     */
    public function templateTermSet(): BelongsTo
    {
        return $this->belongsTo(TemplateTermSet::class);
    }
}
