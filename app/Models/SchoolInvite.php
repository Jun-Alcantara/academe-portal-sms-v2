<?php

namespace App\Models;

use App\Tenancy\BelongsToSchool;
use Database\Factories\SchoolInviteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

#[Fillable(['school_id', 'user_id', 'email', 'token_hash', 'expires_at', 'accepted_at', 'revoked_at'])]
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
     * Issue the school admin's invite, returning the invite and the one and
     * only copy of its plain token. The caller must put that in the email,
     * because only its hash is stored and it can never be recovered afterwards.
     *
     * Any school admin invite the school already had is revoked first, so
     * resending makes the previous link stop working. Revoked, not accepted:
     * the two have to stay apart, or nothing afterwards can tell a link
     * someone used from one we replaced. Staff invites are left alone.
     *
     * @return array{0: self, 1: string}
     */
    public static function issueFor(School $school, string $email): array
    {
        $school->invites()->forSchoolAdmin()->outstanding()->update(['revoked_at' => now()]);

        return self::issue($school, [
            'email' => $email,
            'expires_at' => now()->addDays((int) config('schools.invite_expires_after_days')),
        ]);
    }

    /**
     * Issue an invite for a staff account that already exists, replacing any
     * link that person still has out. Everyone else's invites are untouched.
     *
     * @return array{0: self, 1: string}
     */
    public static function issueForStaff(User $user): array
    {
        $school = $user->school;

        $school->invites()->where('user_id', $user->id)->outstanding()->update(['revoked_at' => now()]);

        return self::issue($school, [
            'user_id' => $user->id,
            'email' => $user->email,
            'expires_at' => now()->addDays((int) config('schools.staff_invite_expires_after_days')),
        ]);
    }

    /**
     * Issue the invite a new guardian sets their password with, from the
     * school that approved their child. The link opens on that school's
     * address, which is the only one the guardian has heard of.
     *
     * Any link this school already sent them stops working. One from
     * another school is left alone: both open the same account, and using
     * either one revokes the rest.
     *
     * @return array{0: self, 1: string}
     */
    public static function issueForGuardian(School $school, User $guardian): array
    {
        $school->invites()->where('user_id', $guardian->id)->outstanding()->update(['revoked_at' => now()]);

        return self::issue($school, [
            'user_id' => $guardian->id,
            'email' => $guardian->email,
            'expires_at' => now()->addDays((int) config('schools.guardian_invite_expires_after_days')),
        ]);
    }

    /**
     * Whether this invite is for a guardian rather than for staff: an
     * account made beforehand that belongs to no school.
     */
    public function isForGuardian(): bool
    {
        return $this->user !== null && $this->user->school_id === null && ! $this->user->isSuperAdmin();
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array{0: self, 1: string}
     */
    private static function issue(School $school, array $attributes): array
    {
        $token = Str::random(64);

        $invite = $school->invites()->create($attributes + ['token_hash' => Hash::make($token)]);

        return [$invite, $token];
    }

    /**
     * The staff account this invite was made for, or null for the school
     * admin's invite, which makes its account only when it is accepted.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The school admin's invites, as opposed to staff ones.
     *
     * @param  Builder<self>  $query
     */
    public function scopeForSchoolAdmin(Builder $query): void
    {
        $query->whereNull('user_id');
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
     * Invites a person actually used.
     *
     * @param  Builder<self>  $query
     */
    public function scopeAccepted(Builder $query): void
    {
        $query->whereNotNull('accepted_at');
    }
}
