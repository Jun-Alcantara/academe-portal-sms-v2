<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A grade level inside a ready-made setup. The template twin of GradeLevel. */
#[Fillable(['template_level_category_id', 'name', 'position'])]
class TemplateGradeLevel extends Model
{
    use HasFactory;

    /**
     * @return BelongsTo<TemplateLevelCategory, $this>
     */
    public function templateLevelCategory(): BelongsTo
    {
        return $this->belongsTo(TemplateLevelCategory::class);
    }
}
