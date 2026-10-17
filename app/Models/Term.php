<?php

namespace App\Models;

use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One term inside a term set, e.g. "Q1". A name and a place in the order,
 * nothing else — a term's dates belong to the school year it runs in.
 */
#[Fillable(['school_id', 'term_set_id', 'name', 'position'])]
class Term extends Model
{
    use BelongsToSchool, HasFactory;

    /**
     * @return BelongsTo<TermSet, $this>
     */
    public function termSet(): BelongsTo
    {
        return $this->belongsTo(TermSet::class);
    }
}
