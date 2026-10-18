<?php

namespace App\Staff;

use App\Models\StaffEvent;
use App\Models\User;
use Spatie\Permission\Models\Role;

/**
 * Staff and roles in the shape the staff screens draw them.
 *
 * Only what a screen shows goes out. A password, or whether one is set, never
 * does — "invited" is the most any screen says about it.
 */
class StaffPresenter
{
    public function __construct(private StaffRules $rules) {}

    /**
     * One staff member, for the list and the top of their own page.
     *
     * @return array<string, mixed>
     */
    public function row(User $staff): array
    {
        $status = match (true) {
            $staff->isDeactivated() => 'deactivated',
            $staff->hasNotJoined() => 'invited',
            default => 'active',
        };

        return [
            'id' => $staff->id,
            'name' => $staff->name,
            'email' => $staff->email,
            'avatarUrl' => $staff->avatarUrl(),
            'status' => $status,
            'inviteExpired' => $status === 'invited' && ! $this->hasLiveInvite($staff),
            'roleIds' => $staff->roles->pluck('id')->values(),
            'roleNames' => $staff->roles->pluck('name')->sort()->values(),
            'url' => route('school.staff.show', $staff),
        ];
    }

    /**
     * Read from the list's own query when it asked, so a long staff list is
     * not one extra query per person.
     */
    private function hasLiveInvite(User $staff): bool
    {
        return $staff->has_live_invite ?? $staff->invites()->outstanding()->exists();
    }

    /**
     * Every role in the school, each saying whether this actor may give it
     * and, when not, why — so the screen can show the box greyed out with a
     * reason rather than leave someone wondering why it will not tick.
     *
     * @return list<array{id: int, name: string, grantable: bool, reason: string|null}>
     */
    public function roleChoices(User $actor): array
    {
        return Role::query()
            ->with('permissions')
            ->where('school_id', $actor->school_id)
            ->orderBy('name')
            ->get()
            ->map(function (Role $role) use ($actor) {
                $grantable = $this->rules->canGrant($actor, $role);

                return [
                    'id' => $role->id,
                    'name' => $role->name,
                    'grantable' => $grantable,
                    'reason' => $grantable ? null : ucfirst($this->rules->whyNotGrantable($role)),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * What has happened to this person, newest first.
     *
     * @return list<array{id: int, action: string, actor: string, summary: string|null, at: string}>
     */
    public function history(User $staff): array
    {
        return $staff->school->staffEvents()
            ->where('subject_id', $staff->id)
            ->with('actor')
            ->latest('id')
            ->get()
            ->map(fn (StaffEvent $event) => [
                'id' => $event->id,
                'action' => $event->action->label(),
                'actor' => $event->actor?->name ?? 'The system',
                'summary' => $event->summary(),
                'at' => $event->created_at->format('M j, Y g:i A'),
            ])
            ->values()
            ->all();
    }
}
