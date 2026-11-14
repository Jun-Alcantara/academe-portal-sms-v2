<?php

namespace App\Staff;

use App\Models\School;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * The Super Admin signing in as someone at a school.
 *
 * The Super Admin's area and a school sit on different addresses, and locally
 * each address keeps its own session, so the hand-over is a one-time link:
 * issued on the Super Admin's address, used once on the school's. Only a hash
 * of the token is kept, and it lasts a minute, so a link that leaks from the
 * browser history is already dead.
 */
class Impersonation
{
    /** Where the session remembers who is really signed in. */
    public const SESSION_KEY = 'impersonator_id';

    private const LIFETIME_SECONDS = 60;

    /**
     * A link that signs the Super Admin in as this person on their school's
     * address.
     */
    public function issue(User $superAdmin, User $user): string
    {
        $token = Str::random(64);

        Cache::put($this->cacheKey($token), [
            'impersonator_id' => $superAdmin->id,
            'user_id' => $user->id,
            'school_id' => $user->school_id,
        ], self::LIFETIME_SECONDS);

        return $user->school->url("impersonate/{$token}");
    }

    /**
     * Use a token up, handing back who is signing in as whom, or null when it
     * is unknown, used, run out, or meant for another school.
     *
     * @return array{impersonator: User, user: User}|null
     */
    public function redeem(string $token, School $school): ?array
    {
        $entry = Cache::pull($this->cacheKey($token));

        if ($entry === null || $entry['school_id'] !== $school->id) {
            return null;
        }

        $impersonator = User::find($entry['impersonator_id']);
        $user = User::find($entry['user_id']);

        if ($impersonator === null || ! $impersonator->isSuperAdmin() || $user === null || ! $this->canBecome($user, $school)) {
            return null;
        }

        return ['impersonator' => $impersonator, 'user' => $user];
    }

    /**
     * Only someone who could sign in themselves: joined, not switched off, and
     * at this school.
     */
    public function canBecome(User $user, School $school): bool
    {
        return $user->belongsToSchool($school) && ! $user->hasNotJoined() && ! $user->isDeactivated();
    }

    private function cacheKey(string $token): string
    {
        return 'impersonation:'.hash('sha256', $token);
    }
}
