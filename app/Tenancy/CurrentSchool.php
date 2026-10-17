<?php

namespace App\Tenancy;

use App\Models\School;
use RuntimeException;

/**
 * The school the current request belongs to.
 *
 * Registered as a singleton and filled in once, by ResolveSchool, from the
 * subdomain that was typed. Everything downstream — the global scope that
 * keeps schools apart, Spatie's team id, the screens themselves — reads it
 * from here rather than working it out again, because two places deciding
 * which school this is would eventually disagree.
 *
 * It stays empty on the Super Admin's address, which belongs to no school.
 */
class CurrentSchool
{
    private ?School $school = null;

    public function set(School $school): void
    {
        $this->school = $school;
    }

    public function get(): ?School
    {
        return $this->school;
    }

    public function isSet(): bool
    {
        return $this->school !== null;
    }

    public function id(): ?int
    {
        return $this->school?->id;
    }

    /**
     * The school, insisting there is one.
     *
     * For code that only ever runs inside a school and would be meaningless
     * without it — failing loudly beats quietly reading another school's data.
     */
    public function getOrFail(): School
    {
        return $this->school ?? throw new RuntimeException(
            'No current school. This code ran outside a school address.'
        );
    }
}
