<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Front-end theme
    |--------------------------------------------------------------------------
    | Blade views live in resources/views/themes/{theme}, static files in
    | public/themes/{theme}.
    */
    'theme' => env('LMS_THEME', 'summit'),

    // Pages the active theme does not provide yet are rendered with this one.
    'fallback_theme' => 'edugator',

    // Interface languages (code => name shown in the language switch). Translation files: resources/lang/{code}/.
    'locales' => ['en' => 'English', 'bn' => 'বাংলা'],

    /*
    |--------------------------------------------------------------------------
    | Media disk
    |--------------------------------------------------------------------------
    | Disk (config/filesystems.php) that holds uploaded media.
    */
    'media_disk' => env('LMS_MEDIA_DISK', 'media'),

    /*
    |--------------------------------------------------------------------------
    | Self registration
    |--------------------------------------------------------------------------
    | Employees are normally created by the HR integration or by an administrator.
    | Enable this to let anyone with a company e-mail address register themselves.
    */
    'allow_registration' => env('LMS_ALLOW_REGISTRATION', false),

    // Only addresses on these domains may self register (empty = any domain).
    'registration_domains' => array_filter(explode(',', env('LMS_REGISTRATION_DOMAINS', 'summitcommunications.net'))),

    /*
    |--------------------------------------------------------------------------
    | Companies
    |--------------------------------------------------------------------------
    | users.company_name / courses.company values and the course every new employee
    | of that company is automatically enrolled in by the HR integration API.
    */
    /*
    |--------------------------------------------------------------------------
    | Course bundles (.zip)
    |--------------------------------------------------------------------------
    | Upper limits when a bundle is opened (zip bombs, runaway uploads). Also raise PHP's upload_max_filesize / post_max_size for big videos.
    */
    'bundle' => ['max_mb' => (int) env('LMS_BUNDLE_MAX_MB', 2048), 'max_files' => 3000],

    'companies' => [
        'scomm' => ['label' => 'SComm', 'default_course_id' => env('LMS_DEFAULT_COURSE_SCOMM', 7)],
        'stl' => ['label' => 'STL', 'default_course_id' => env('LMS_DEFAULT_COURSE_STL', 8)],
    ],

    /*
    |--------------------------------------------------------------------------
    | HR integration API (POST /api/new-user)
    |--------------------------------------------------------------------------
    | Shared secret sent as "Authorization: Bearer <token>". The endpoint is disabled
    | while the token is empty.
    */
    'api_token' => env('LMS_API_TOKEN'),

    /*
    |--------------------------------------------------------------------------
    | Reminder e-mails (php artisan lms:send-reminders)
    |--------------------------------------------------------------------------
    */
    'reminder' => [
        'throttle_seconds' => (int) env('LMS_REMINDER_THROTTLE', 1),
        'telegram_url' => env('LMS_TELEGRAM_URL'),
        'telegram_chat_id' => env('LMS_TELEGRAM_CHAT_ID'),
    ],

    // Support contact shown in notification e-mails.
    'support_email' => env('LMS_SUPPORT_EMAIL'),
];
