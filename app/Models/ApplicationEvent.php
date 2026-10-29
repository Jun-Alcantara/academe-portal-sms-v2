<?php

namespace App\Models;

use App\Enums\ApplicationEventKind;
use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One step in an application's history: what happened, who did it (nobody
 * for the family), the note sent with it, and, when the family changed
 * answers, each one before and after. Written where the step happens and
 * never edited, because a history that can be edited is not one.
 */
#[Fillable(['school_id', 'application_id', 'kind', 'done_by', 'note', 'changes', 'happened_at'])]
class ApplicationEvent extends Model
{
    use BelongsToSchool;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => ApplicationEventKind::class,
            // list<array{label: string, before: string|null, after: string|null}>
            'changes' => 'array',
            'happened_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function doneBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'done_by');
    }

    /**
     * @return BelongsTo<Application, $this>
     */
    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }
}
