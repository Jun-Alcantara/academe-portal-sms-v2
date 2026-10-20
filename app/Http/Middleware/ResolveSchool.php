<?php

namespace App\Http\Middleware;

use App\Models\School;
use App\Tenancy\CurrentSchool;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Works out which school a request belongs to, from the address that was
 * typed, and sets it for everything downstream.
 *
 * Runs on every request to a school address. Two things are set here, from
 * the one school this resolves to: the current school the global scope reads,
 * and Spatie's team id that every permission check reads. They are set
 * together deliberately, because if they could drift apart they eventually would,
 * and the result would be someone holding a role at one school while reading
 * another's records.
 *
 * An address no school owns is an ordinary 404. It says nothing about which
 * addresses do exist.
 */
class ResolveSchool
{
    public function handle(Request $request, Closure $next): Response
    {
        $subdomain = $this->subdomainFrom($request);

        abort_if($subdomain === null, 404);

        $school = School::where('subdomain', $subdomain)->first();

        abort_if($school === null, 404);

        app(CurrentSchool::class)->set($school);

        /*
         * Spatie scopes roles by team, and the team is the school. Without
         * this every permission check in the request silently finds nothing.
         */
        setPermissionsTeamId($school->id);

        /*
         * The session is shared across subdomains in production, so a signed-in
         * person arriving here may belong to a different school entirely, or to
         * none. Re-reading the role cache against this school is what keeps
         * their permissions from carrying over.
         */
        if (Auth::hasUser()) {
            Auth::user()->unsetRelation('roles')->unsetRelation('permissions');
        }

        return $next($request);
    }

    /**
     * The school part of the host, or null if this is not a school address.
     *
     * Compared against the configured base domain rather than parsed, so the
     * same code works for "mpnhs.localhost" locally and for
     * "mpnhs.academeportal.com" live. The base domain may carry a port; the
     * host never does, so the port is stripped before comparing.
     */
    private function subdomainFrom(Request $request): ?string
    {
        $base = (string) preg_replace('/:\d+$/', '', (string) config('schools.base_domain'));
        $host = $request->getHost();
        $suffix = '.'.$base;

        if (! str_ends_with($host, $suffix)) {
            return null;
        }

        $subdomain = substr($host, 0, -strlen($suffix));

        return $subdomain === '' ? null : $subdomain;
    }
}
