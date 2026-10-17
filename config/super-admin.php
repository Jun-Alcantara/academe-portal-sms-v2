<?php

return [

    /*
    |--------------------------------------------------------------------------
    | The first Super Admin
    |--------------------------------------------------------------------------
    |
    | SMS v2 has no public sign-up, so the account that sits above every school
    | and creates them cannot be made through the website. These values are
    | what the Super Admin seeder uses to create it on a fresh installation.
    |
    | They belong in the environment file, never here: a password written into
    | a config file is a password committed to the repository. With either one
    | left empty the seeder does nothing and says so.
    |
    */

    'name' => env('SUPER_ADMIN_NAME', 'Super Admin'),

    'email' => env('SUPER_ADMIN_EMAIL'),

    'password' => env('SUPER_ADMIN_PASSWORD'),

];
