<?php

return [

    /*
     * The domain every address in the system hangs off.
     *
     * A school is reached at "{subdomain}.{base}" and the Super Admin area at
     * "{admin_subdomain}.{base}". Nothing anywhere else may hard-code a host:
     * this is the single place local, staging and production differ.
     *
     * Locally this is "localhost" and the application is served by
     * `php artisan serve` on port 8000, so the base carries its port, because
     * a generated link without it is dead. Browsers resolve anything ending in
     * ".localhost" to this machine by themselves, so a school created a moment
     * ago is reachable with no DNS, no hosts file and nothing to install.
     *
     * One thing does not work locally: browsers refuse a cookie scoped to
     * ".localhost", so each host keeps its own session. Production shares one
     * session across every subdomain (see SESSION_DOMAIN), which is what makes
     * the per-request school check in EnsureUserBelongsToSchool necessary.
     * To exercise that shared-session behaviour by hand, point this at
     * "127.0.0.1.nip.io:8000" and SESSION_DOMAIN at ".127.0.0.1.nip.io",
     * a real multi-label domain that cookies behave normally on. It needs an
     * internet connection, which is why it is not the default.
     */
    'base_domain' => env('SCHOOL_BASE_DOMAIN', 'localhost:8000'),

    /*
     * Where the Super Admin signs in. Deliberately away from the addresses
     * school staff use, so a copied school login page cannot be used to catch
     * the one account that can reach every school.
     */
    'admin_subdomain' => env('SCHOOL_ADMIN_SUBDOMAIN', 'admin'),

    /*
     * Subdomains a school may not take.
     *
     * "admin" is the Super Admin area and "app" is reserved for the guardian
     * dashboard. A school that booked either would make that area unreachable,
     * so these are refused when the school is created rather than discovered
     * afterwards, when the only fix is a rename that breaks printed documents.
     */
    'reserved_subdomains' => [
        'admin', 'app', 'www', 'mail', 'api', 'static', 'assets',
        'cdn', 'ftp', 'smtp', 'webmail', 'support', 'help', 'status',
    ],

    /*
     * How long a school admin's invite link stays good for, in days.
     *
     * Read by both the link itself and the message shown when one has expired,
     * so the two can never disagree.
     */
    'invite_expires_after_days' => env('SCHOOL_INVITE_EXPIRES_AFTER_DAYS', 14),

    /*
     * How long a staff member's invite link stays good for, in days. Shorter
     * than the school admin's: a staff invite comes from someone at the school
     * who can resend it in a moment, not from the Super Admin.
     */
    'staff_invite_expires_after_days' => env('STAFF_INVITE_EXPIRES_AFTER_DAYS', 7),

    /*
     * How long the link a new guardian sets their password with stays good
     * for, in days. Longer than staff: a parent reads school email less
     * often, and nobody can resend it for them yet.
     */
    'guardian_invite_expires_after_days' => env('GUARDIAN_INVITE_EXPIRES_AFTER_DAYS', 30),

    /*
     * The largest logo a school may upload, in kilobytes.
     */
    'max_logo_kilobytes' => 3072,

    /*
     * The largest profile picture a staff member may be given, in kilobytes.
     *
     * Smaller than a logo on purpose. A logo is uploaded once by one person;
     * profile pictures come straight off phones, one per member of staff, and
     * are only ever drawn at thumbnail size.
     */
    'max_avatar_kilobytes' => 2048,
];
