<?php

namespace App\Models;

use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One charge given to many students of one school year at once, such as a
 * field trip for Grade 5.
 *
 * Each student it reaches gets a StudentCharge of their own, so paying,
 * removing or cancelling works on one student without touching the rest.
 * This row keeps what was charged and who it was for, so it can be opened
 * again to add students who enrolled since.
 */
#[Fillable([
    'school_id', 'school_year_id', 'fee_item_id', 'fee_item_option_id', 'name', 'option_name',
    'amount_centavos', 'due_on', 'target_type', 'target_ids', 'created_by',
])]
class BulkCharge extends Model
{
    use BelongsToSchool;

    public const FOR_SCHOOL = 'school';

    public const FOR_GRADE_LEVELS = 'grade_levels';

    public const FOR_SECTIONS = 'sections';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount_centavos' => 'integer',
            'due_on' => 'date',
            'target_ids' => 'array',
        ];
    }

    /**
     * @return BelongsTo<SchoolYear, $this>
     */
    public function schoolYear(): BelongsTo
    {
        return $this->belongsTo(SchoolYear::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Each student's own charge from it, removed ones included.
     *
     * @return HasMany<StudentCharge, $this>
     */
    public function charges(): HasMany
    {
        return $this->hasMany(StudentCharge::class);
    }

    /** "Uniform (Medium)", or the name alone for an item without sizes. */
    public function label(): string
    {
        return $this->option_name === null ? $this->name : "{$this->name} ({$this->option_name})";
    }
}
