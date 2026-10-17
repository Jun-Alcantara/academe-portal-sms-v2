<?php

namespace App\Models;

use App\Tenancy\BelongsToSchool;
use Database\Factories\SchoolInviteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

#[Fillable(['school_id', 'email', 'token_hash', 'expires_at', 'accepted_at', 'revoked_at'])]
class SchoolInvite extends Model
{
    /** @use HasFactory<SchoolInviteFactory> */
    use BelongsToSchool, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'accepted_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    /**
     * Issue an invite for a school, returning the invite and the one and only
     * copy of its plain token — the caller must put that in the email, because
     * only its hash is stored and it can never be recovered afterwards.
     *
     * Any invite the school already had is revoked first, so resending makes
     * the previous link stop working. Revoked, not accepted: the two have to
     * stay apart, or nothing afterwards can tell a link someone used from one
     * we replaced.
     *
     * @return array{0: self, 1: string}
     */
    public static function issueFor(School $school, string $email): array
    {
        $school->invites()->outstanding()->update(['revoked_at' => now()]);

        $token = Str::random(64);

        $invite = $school->invites()->create([
            'email' => $email,
            'token_hash' => Hash::make($token),
            'expires_at' => now()->addDays((int) config('schools.invite_expires_after_days')),
        ]);

        return [$invite, $token];
    }

    /**
     * Find the outstanding invite a plain token belongs to, or null.
     *
     * The token is hashed, so it cannot be looked up directly. Only invites
     * that are still outstanding and still in date are considered, which is
     * what makes a used, revoked or expired link fail here rather than
     * deeper in.
     */
    public static function findByToken(School $school, string $token): ?self
    {
        return $school->invites()
            ->outstanding()
            ->get()
            ->first(fn (self $invite) => Hash::check($token, $invite->token_hash));
    }

    /**
     * Invites that can still be used: never used, never replaced, in date.
     *
     * @param  Builder<self>  $query
     */
    public function scopeOutstanding(Builder $query): void
    {
        $query->whereNull('accepted_at')
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now());
    }

    /**
     * Invites a person actually used. At most one per school for now, since
     * issuing a new one revokes whatever came before it.
     *
     * @param  Builder<self>  $query
     */
    public function scopeAccepted(Builder $query): void
    {
        $query->whereNotNull('accepted_at');
    }
}
