<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Authentication Driver
    |--------------------------------------------------------------------------
    |
    | This determines how users authenticate with the application.
    |
    | Supported: "local", "entra"
    |
    | - local: Standard email + password authentication
    | - entra: Microsoft Entra ID (NetID-based) via Socialite OIDC
    |
    */
    'driver' => env('AUTH_DRIVER', 'local'),

    /*
    |--------------------------------------------------------------------------
    | Auto-Create Users (Entra mode only)
    |--------------------------------------------------------------------------
    |
    | When true, users who successfully authenticate via Entra will be
    | automatically created in the local database if they don't exist.
    | Authorization still requires an active local user thereafter.
    |
    */
    'auto_create_users' => env('ENTRA_AUTO_CREATE_USERS', env('CAS_AUTO_CREATE_USERS', false)),

    /*
    |--------------------------------------------------------------------------
    | Default Role for Auto-Created Users
    |--------------------------------------------------------------------------
    |
    | When Entra users are auto-created, they will be assigned this role.
    |
    | Supported: "team", "client"
    |
    */
    'default_role' => env('ENTRA_DEFAULT_ROLE', env('CAS_DEFAULT_ROLE', 'team')),

    /*
    |--------------------------------------------------------------------------
    | Masquerade NetID (local development only)
    |--------------------------------------------------------------------------
    |
    | When set, skips the Entra redirect and signs in as this NetID.
    | Never enable this in production.
    |
    */
    'masquerade_netid' => env('ENTRA_MASQUERADE'),
];
