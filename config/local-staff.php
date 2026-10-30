<?php

return [

    /*
    |--------------------------------------------------------------------------
    | A test staff login, on a developer's own machine
    |--------------------------------------------------------------------------
    |
    | Staff accounts only come from an invitation, so a fresh copy of the
    | database has nobody to sign in as on a school's address. These values
    | are what the local staff seeder uses to make one School Admin in the
    | school named, for checking screens by hand.
    |
    | They belong in the environment file, never here, the same as the Super
    | Admin's. The seeder does nothing outside a local installation, and does
    | nothing with any of these left empty.
    |
    */

    'school' => env('LOCAL_STAFF_SCHOOL'),

    'email' => env('LOCAL_STAFF_EMAIL'),

    'password' => env('LOCAL_STAFF_PASSWORD'),

];
