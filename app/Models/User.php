<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password', 'is_super_admin', 'school_id'])]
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
        ];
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
         * absent from the instance that created it — and absent is not false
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
     * Whether this account may act inside the given school.
     *
     * Asked on every request, not once at sign-in. In production one session
     * cookie covers every subdomain, so being signed in says nothing about
     * which school the person belongs to — only this does.
     */
    public function belongsToSchool(School $school): bool
    {
        return $this->school_id === $school->id;
    }
}
