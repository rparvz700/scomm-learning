<?php

use Illuminate\Support\Facades\Auth;

/**
 * Items of the dashboard side menu: [route name => [name, icon, is_active]].
 */
function dashboard_menu(): array
{
    $menu = [];
    $user = Auth::user();

    if ($user->isInstructor()) {
        $menu = [
            'create_course' => [
                'name' => __t('create_new_course'),
                'icon' => '<i class="la la-chalkboard-teacher"></i>',
                'is_active' => request()->is('dashboard/courses/new'),
            ],
            'my_courses' => [
                'name' => __t('my_courses'),
                'icon' => '<i class="la la-graduation-cap"></i>',
                'is_active' => request()->is('dashboard/my-courses'),
            ],
            'my_courses_reviews' => [
                'name' => __t('my_courses_reviews'),
                'icon' => '<i class="la la-star"></i>',
                'is_active' => request()->is('dashboard/my-courses-reviews*'),
            ],
            'courses_has_quiz' => [
                'name' => __t('quiz_attempts'),
                'icon' => '<i class="la la-check-double"></i>',
                'is_active' => request()->is('dashboard/courses-has-quiz*'),
            ],
            'enrollment_requests' => [
                'name' => __t('enrollment_requests'),
                'icon' => '<i class="la la-user-clock"></i>',
                'is_active' => request()->is('dashboard/enrollment-requests*'),
            ],
            'courses_has_assignments' => [
                'name' => __t('assignments'),
                'icon' => '<i class="la la-star"></i>',
                'is_active' => request()->is('dashboard/assignments*'),
            ],
        ];
    }

    $menu += [
        'enrolled_courses' => [
            'name' => __t('enrolled_courses'),
            'icon' => '<i class="la la-pencil-square-o"></i>',
            'is_active' => request()->is('dashboard/enrolled-courses*'),
        ],
        'wishlist' => [
            'name' => __t('wishlist'),
            'icon' => '<i class="la la-heart-o"></i>',
            'is_active' => request()->is('dashboard/wishlist*'),
        ],
        'reviews_i_wrote' => [
            'name' => __t('reviews'),
            'icon' => '<i class="la la-star-half-alt"></i>',
            'is_active' => request()->is('dashboard/reviews-i-wrote*'),
        ],
        'my_quiz_attempts' => [
            'name' => __t('my_quiz_attempts'),
            'icon' => '<i class="la la-question-circle-o"></i>',
            'is_active' => request()->is('dashboard/my-quiz-attempts*'),
        ],
        'profile_settings' => [
            'name' => __t('settings'),
            'icon' => '<i class="la la-tools"></i>',
            'is_active' => request()->is('dashboard/settings*'),
        ],
    ];

    if ($user->isAdmin()) {
        $menu['admin'] = [
            'name' => __t('go_to_admin'),
            'icon' => '<i class="la la-cogs"></i>',
        ];
    }

    return $menu;
}

/**
 * Tabs of the course editor.
 */
function course_edit_navs(): array
{
    return [
        'edit_course_information' => [
            'name' => __t('information'),
            'icon' => '<i class="la la-info-circle"></i>',
            'is_active' => request()->is('dashboard/courses/*/information'),
        ],
        'edit_course_curriculum' => [
            'name' => __t('curriculum'),
            'icon' => '<i class="la la-th-list"></i>',
            'is_active' => request()->is('dashboard/courses/*/curriculum'),
        ],
        'edit_course_enrollment' => [
            'name' => __t('enrollment'),
            'icon' => '<i class="la la-user-plus"></i>',
            'is_active' => request()->is('dashboard/courses/*/enrollment'),
        ],
        'edit_course_drip' => [
            'name' => __t('drip'),
            'icon' => '<i class="la la-fill-drip"></i>',
            'is_active' => request()->is('dashboard/courses/*/drip'),
        ],
    ];
}
