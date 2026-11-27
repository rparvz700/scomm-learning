<?php

return [

    /*
    | The app that was imported used the "$2a$" flavour of bcrypt (cost 8) for its passwords. PHP only reports "$2y$" hashes as bcrypt, so with
    | HASH_VERIFY on, Laravel refuses them ("This password does not use the Bcrypt algorithm"). The check itself works for both, so it is off here.
    | A successful login re-hashes the password in the current format (rehash_on_login), so old hashes disappear as people sign in.
    */
    'driver' => env('HASH_DRIVER', 'bcrypt'),

    'bcrypt' => [
        'rounds' => env('BCRYPT_ROUNDS', 12),
        'verify' => env('HASH_VERIFY', false),
        'limit' => env('BCRYPT_LIMIT', null),
    ],

    'argon' => [
        'memory' => env('ARGON_MEMORY', 65536),
        'threads' => env('ARGON_THREADS', 1),
        'time' => env('ARGON_TIME', 4),
        'verify' => env('HASH_VERIFY', false),
    ],

    'rehash_on_login' => true,

];
