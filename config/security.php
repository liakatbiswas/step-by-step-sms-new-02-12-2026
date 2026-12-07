<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Two-Factor Enforcement
    |--------------------------------------------------------------------------
    |
    | TOTP two-factor authentication is available to every account. Set this
    | to true in production AFTER the Super Admin has enrolled and saved the
    | recovery codes; until then Super Admins are sent to the profile page to
    | complete enrollment.
    |
    */
    'require_two_factor_for_super_admin' => env('REQUIRE_TWO_FACTOR_FOR_SUPER_ADMIN', false),

];
