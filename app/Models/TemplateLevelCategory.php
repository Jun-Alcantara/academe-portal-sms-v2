<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A grade level group inside a ready-made setup. Twin of LevelCategory. */
#[Fillable(['setup_template_id', 'template_term_set_id', 'name', 'position'])]
class TemplateLevelCategory extends Model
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
     * @return BelongsTo<TemplateTermSet, $this>
     */
    public function templateTermSet(): BelongsTo
    {
        return $this->belongsTo(TemplateTermSet::class);
    }

    /**
     * @return HasMany<TemplateGradeLevel, $this>
     */
    public function gradeLevels(): HasMany
    {
        return $this->hasMany(TemplateGradeLevel::class)->orderBy('position');
    }
}
