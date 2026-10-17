<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A term set inside a ready-made setup. The template twin of TermSet. */
#[Fillable(['setup_template_id', 'name', 'position'])]
class TemplateTermSet extends Model
{
    use HasFactory;

    /**
     * @return BelongsTo<SetupTemplate, $this>
     */
    public function setupTemplate(): BelongsTo
    {
        return $this->belongsTo(SetupTemplate::class);
    }

    /**
     * @return HasMany<TemplateTerm, $this>
     */
    public function terms(): HasMany
    {
        return $this->hasMany(TemplateTerm::class)->orderBy('position');
    }
}
