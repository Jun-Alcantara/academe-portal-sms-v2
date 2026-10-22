<?php

namespace App\Sections;

use App\Models\School;
use App\Models\User;

/**
 * Who a section's adviser can be picked from, and how an adviser is shown.
 *
 * Anyone on the school's staff who has not been deactivated may advise a
 * section. There is no role filter, because the School Admin and a registrar
 * advise sections in a small school as readily as a teacher does, and no
 * password filter, so a person who was invited and has not joined yet can
 * be chosen ahead of the school year.
 */
class AdviserOptions
{
    /**
     * The people who can be picked, by name.
     *
     * Users are not scoped to a school on their own, so this goes through
     * the school's own staff. Another school's staff cannot appear.
     *
     * @return list<array{id: int, name: string, invited: bool}>
     */
    public static function for(School $school): array
    {
        return $school->users()
            ->whereNull('deactivated_at')
            ->orderBy('name')
            ->orderBy('id')
            ->get()
            ->map(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
                'invited' => $user->hasNotJoined(),
            ])
            ->all();
    }

    /**
     * A section's adviser as the screen needs it, or null for none.
     *
     * A deactivated adviser is still shown, with the flag, because the
     * section was theirs that year and a closed year must keep saying so.
     *
     * @return array{id: int, name: string, deactivated: bool}|null
     */
    public static function describe(?User $adviser): ?array
    {
        if ($adviser === null) {
            return null;
        }

        return [
            'id' => $adviser->id,
            'name' => $adviser->name,
            'deactivated' => $adviser->isDeactivated(),
        ];
    }
}
