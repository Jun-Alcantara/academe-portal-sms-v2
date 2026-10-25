<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'avatar_path', 'password', 'is_super_admin', 'school_id', 'deactivated_at', 'getting_started_hidden_at'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_super_admin' => 'boolean',
            'deactivated_at' => 'datetime',
            'getting_started_hidden_at' => 'datetime',
        ];
    }

    /**
     * A link the browser can show this person's profile picture from, or null
     * when they have not uploaded one.
     *
     * Null is the ordinary case, not a failure: a screen that gets null draws
     * the person's initials instead, which is always right and always there.
     */
    public function avatarUrl(): ?string
    {
        return $this->avatar_path === null
            ? null
            : Storage::disk('public')->url($this->avatar_path);
    }

    /**
     * Whether this account has been switched off. A deactivated account
     * cannot sign in, and one already signed in is turned away on its next
     * request.
     */
    public function isDeactivated(): bool
    {
        return $this->deactivated_at !== null;
    }

    /**
     * Whether this person was invited and has not yet chosen a password.
     *
     * A staff account exists from the moment of the invite, so its roles can
     * be set beforehand; the password is the person's own to choose, so until
     * they accept there is none.
     */
    public function hasNotJoined(): bool
    {
        return $this->password === null;
    }

    /**
     * Whether this account holds the School Admin role in its own school.
     */
    public function isSchoolAdmin(): bool
    {
        return $this->hasRole(School::ADMIN_ROLE);
    }

    /**
     * @return HasMany<SchoolInvite, $this>
     */
    public function invites(): HasMany
    {
        return $this->hasMany(SchoolInvite::class);
    }

    /**
     * Whether this account sits above every school.
     *
     * Deliberately not a Spatie role: those are scoped to a school, and a
     * Super Admin belongs to none. See the migration that adds the column.
     */
    public function isSuperAdmin(): bool
    {
        /*
         * Cast rather than returned as-is. The column has a default, so a
         * record created without naming it is false in the database but
         * absent from the instance that created it, and absent is not false
         * until something makes it so. Anything other than an explicit true
         * is not a Super Admin.
         */
        return (bool) $this->is_super_admin;
    }

    /**
     * The school this account works at.
     *
     * Null for the two kinds of account that belong to no school: the Super
     * Admin, who sits above all of them, and a guardian, whose one login
     * reaches their children wherever they study.
     *
     * @return BelongsTo<School, $this>
     */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    /**
     * The students this person looks after as a guardian, at any school.
     *
     * For the guardian's own eyes only. A school reads guardians the other
     * way round, through Student::guardians(), so it never sees this list.
     *
     * @return BelongsToMany<Student, $this>
     */
    public function children(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'guardian_student', 'guardian_id', 'student_id')
            ->withPivot('relationship')
            ->withTimestamps();
    }

    /**
     * Whether this account may act inside the given school.
     *
     * Asked on every request, not once at sign-in. In production one session
     * cookie covers every subdomain, so being signed in says nothing about
     * which school the person belongs to. Only this does.
     */
    public function belongsToSchool(School $school): bool
    {
        return $this->school_id === $school->id;
    }

    /**
     * People whose name or email holds every word searched for, in any order,
     * so "cruz juan" finds Juan Dela Cruz.
     */
    public function scopeMatching(Builder $query, string $search): void
    {
        foreach (preg_split('/\s+/', trim($search), -1, PREG_SPLIT_NO_EMPTY) as $word) {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $word).'%';

            $query->where(fn (Builder $query) => $query
                ->where('name', 'like', $like)
                ->orWhere('email', 'like', $like));
        }
    }
}
