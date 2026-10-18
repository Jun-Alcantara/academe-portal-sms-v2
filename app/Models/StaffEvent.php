<?php

namespace App\Models;

use App\Enums\StaffAction;
use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One line of a school's staff history. Only ever added, never changed.
 */
#[Fillable(['school_id', 'actor_id', 'subject_id', 'action', 'details'])]
class StaffEvent extends Model
{
    use BelongsToSchool;

    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'action' => StaffAction::class,
            'details' => 'array',
        ];
    }

    /**
     * Record something that happened to a staff member.
     *
     * @param  array<string, mixed>|null  $details
     */
    public static function record(User $subject, StaffAction $action, ?User $actor, ?array $details = null): self
    {
        return self::create([
            'school_id' => $subject->school_id,
            'actor_id' => $actor?->id,
            'subject_id' => $subject->id,
            'action' => $action,
            'details' => $details,
        ]);
    }

    /**
     * One plain sentence about what changed, for the history to show under
     * the action, or null when the action says it all.
     */
    public function summary(): ?string
    {
        $details = $this->details ?? [];
        $list = fn (array $names) => $names === [] ? 'no roles' : implode(', ', $names);

        return match ($this->action) {
            StaffAction::Invited => "Sent to {$details['email']}, as {$list($details['roles'] ?? [])}.",
            StaffAction::InviteResent => "Sent to {$details['email']}.",
            StaffAction::RolesChanged => trim("From {$list($details['from'] ?? [])} to {$list($details['to'] ?? [])}. ".($details['reason'] ?? '')),
            StaffAction::AvatarChanged => ($details['removed'] ?? false) ? 'Back to their initials.' : null,
            StaffAction::DetailsChanged => collect($details['changes'] ?? [])
                ->map(fn (array $change, string $field) => ucfirst($field).": {$change['from']} → {$change['to']}")
                ->implode('. ').'.',
            default => null,
        };
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(User::class, 'subject_id');
    }
}
