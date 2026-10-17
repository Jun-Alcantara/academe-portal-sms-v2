<?php

namespace App\Models;

use App\Enums\SchoolStatus;
use Database\Factories\SchoolFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Storage;

#[Fillable(['subdomain', 'name', 'prefix', 'logo_path', 'status'])]
class School extends Model
{
    /**
     * The one role every school starts with, and the only one this ticket
     * creates. It holds every permission inside its own school and cannot be
     * edited away — see the Gate::before bypass in AppServiceProvider.
     */
    public const ADMIN_ROLE = 'School Admin';

    /** @use HasFactory<SchoolFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => SchoolStatus::class,
        ];
    }

    /**
     * @return HasMany<SchoolInvite, $this>
     */
    public function invites(): HasMany
    {
        return $this->hasMany(SchoolInvite::class);
    }

    /**
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * The newest invite this school has issued, whatever became of it.
     *
     * The school list reads it to say who was invited and how that invite
     * ended: still outstanding, used, or run out of time.
     *
     * @return HasOne<SchoolInvite, $this>
     */
    public function latestInvite(): HasOne
    {
        return $this->hasOne(SchoolInvite::class)->latestOfMany();
    }

    /**
     * The school admin's account, once someone has accepted the invite, or
     * null while nobody has.
     *
     * Taken as the school's oldest account, because accepting the invite is
     * the only way a school gets one and the school admin is always the
     * first. The moment staff invites exist that stops being true and this
     * becomes a lookup for the School Admin role.
     *
     * @return HasOne<User, $this>
     */
    public function admin(): HasOne
    {
        return $this->hasOne(User::class)->oldest('id');
    }

    /**
     * The school's own web address, e.g. "http://mpnhs.localhost:8000".
     *
     * Built from the configured base domain rather than from the incoming
     * request, so a link to one school generated while on another school's
     * address still points where it should.
     */
    public function url(string $path = ''): string
    {
        $scheme = str_contains(config('schools.base_domain'), 'localhost') ? 'http' : 'https';
        $path = ltrim($path, '/');

        // No trailing slash on the bare address, so this matches what
        // route() produces for the same screen and the two can be compared.
        return $scheme.'://'.$this->host().($path === '' ? '' : '/'.$path);
    }

    /**
     * The host part of the school's address, with its port if the base domain
     * carries one. A generated link that drops the port is dead locally.
     */
    public function host(): string
    {
        return $this->subdomain.'.'.config('schools.base_domain');
    }

    /**
     * A link the browser can show the logo from.
     */
    public function logoUrl(): string
    {
        return Storage::disk('public')->url($this->logo_path);
    }
}
