<?php

/*
|--------------------------------------------------------------------------
| HR database sync (read only)
|--------------------------------------------------------------------------
| Off by default. When enabled, `php artisan hr:sync` (daily) copies people and organisation data from one HR table or view into the
| portal. The HR connection is the `hr` entry of config/database.php; use a database user with SELECT only.
| Adjust `columns` to the HR schema: the keys on the left are what the portal needs, the values are the HR column names.
*/
return [
    'enabled' => (bool) env('HR_SYNC_ENABLED', false),
    'connection' => env('HR_DB_CONNECTION', 'hr'),
    'table' => env('HR_TABLE', 'employees'),

    'columns' => [
        'employee_id' => env('HR_COL_EMPLOYEE_ID', 'employee_id'),
        'name' => env('HR_COL_NAME', 'name'),
        'email' => env('HR_COL_EMAIL', 'email'),
        'company' => env('HR_COL_COMPANY', 'company'),
        'department' => env('HR_COL_DEPARTMENT', 'department'),
        'designation' => env('HR_COL_DESIGNATION', 'designation'),
        'manager_employee_id' => env('HR_COL_MANAGER', 'manager_employee_id'),
        'joined_at' => env('HR_COL_JOINED', 'joined_at'),
        'status' => env('HR_COL_STATUS', 'status'),
    ],

    // HR status values that mean "has left": those accounts are blocked (never deleted, never admins).
    'leaver_values' => array_filter(explode(',', (string) env('HR_LEAVER_VALUES', 'left,resigned,terminated,inactive'))),

    // HR company text => portal company code (companies.slug). Unlisted values use their lower-cased text.
    'company_map' => [
        // 'Summit Communications Limited' => 'scomm',
        // 'Summit Telecom Limited' => 'stl',
    ],

    // Create accounts for people who are in HR but not in the portal (they must set a password on first sign-in).
    'create_missing' => (bool) env('HR_CREATE_MISSING', false),

    'chunk' => 500,

    // HR web service used by `php artisan hr:sync-managers` (supervisor e-mail -> users.manager_id). Keep the token in .env only.
    'api' => [
        'url' => env('HR_API_URL'),
        'token' => env('HR_API_TOKEN'),
        'company' => env('HR_API_COMPANY', 'SComm'),
    ],
];
