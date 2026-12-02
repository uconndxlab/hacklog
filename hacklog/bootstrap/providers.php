<?php

return [
    App\Providers\AppServiceProvider::class,

    // LDAP for user lookup
    LdapRecord\Laravel\LdapServiceProvider::class,
];
