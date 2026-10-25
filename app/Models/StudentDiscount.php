<?php

namespace App\Models;

use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A discount given to one student for one school year, picked from the
 * school's discount types.
 *
 * Its own row, so taking it away gives back what it took and nothing else.
 * Removing it stamps removed_at rather than deleting it, so who gave it,
 * who took it away, and what it had taken off all stay readable.
 */
#[Fillable(['school_id', 'student_year_id', 'discount_type_id', 'name', 'given_by', 'given_at', 'removed_by', 'removed_at'])]
class StudentDiscount extends Model
{
    use BelongsToSchool;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'given_at' => 'datetime',
            'removed_at' => 'datetime',
        ];
    }

    /**
     * Null once the school has removed the discount type itself.
     *
     * @return BelongsTo<DiscountType, $this>
     */
    public function discountType(): BelongsTo
    {
        return $this->belongsTo(DiscountType::class);
    }

    /**
     * @return BelongsTo<StudentYear, $this>
     */
    public function studentYear(): BelongsTo
    {
        return $this->belongsTo(StudentYear::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function givenBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'given_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function removedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'removed_by');
    }

    /**
     * What it took off each charge.
     *
     * @return HasMany<StudentChargeDiscount, $this>
     */
    public function amounts(): HasMany
    {
        return $this->hasMany(StudentChargeDiscount::class);
    }

    public function isRemoved(): bool
    {
        return $this->removed_at !== null;
    }
}
