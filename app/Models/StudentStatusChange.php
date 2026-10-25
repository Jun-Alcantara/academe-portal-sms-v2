<?php

namespace App\Models;

use App\Enums\StudentStatus;
use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One line of a yearly record's history: from what, to what, when, why,
 * and who. Written by StudentYear::changeStatus and never edited, because a
 * history that can be edited is not one.
 */
#[Fillable(['school_id', 'student_year_id', 'from_status', 'to_status', 'reason', 'note', 'changed_by', 'changed_at'])]
class StudentStatusChange extends Model
{
    use BelongsToSchool;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'from_status' => StudentStatus::class,
            'to_status' => StudentStatus::class,
            'changed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
