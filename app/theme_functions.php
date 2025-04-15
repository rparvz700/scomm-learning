<?php

function dashboard_menu(){
    $menu = [];

    //$menu['route_name'] = 'value';


    $user = \Illuminate\Support\Facades\Auth::user();

    if ($user->isInstructor()) {

        $pendingDiscusionBadge = '';
        $pendingDiscussionCount = $user->instructor_discussions->where('replied', 0)->count();
        if ($pendingDiscussionCount){
            $pendingDiscusionBadge = "<span class='badge badge-warning float-right'> {$pendingDiscussionCount} </span>";
        }

        $menu = apply_filters('dashboard_menu_for_instructor', [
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
            'courses_has_assignments' => [
                'name' => __t('assignments'),
                'icon' => '<i class="la la-star"></i>',
                'is_active' => request()->is('dashboard/assignments*'),
            ],
            'create_training_session' => [
                'name' => __t('Training Session'),
                'icon' => '<i class="la la-star"></i>',
                'is_active' => request()->is('dashboard/session*'),
            ]
        ]);

    }

    $menu = $menu + apply_filters('dashboard_menu_for_users', [
        'enrolled_courses' => [
            'name' => __t('enrolled_courses'),
            'icon' => '<i class="la la-pencil-square-o"></i>',
            'is_active' => request()->is('dashboard/enrolled-courses*'),
        ],
        // 'wishlist' => [
        //     'name' => __t('wishlist'),
        //     'icon' => '<i class="la la-heart-o"></i>',
        //     'is_active' => request()->is('dashboard/wishlist*'),
        // ],
        'reviews_i_wrote' => [
            'name' => __t('reviews'),
            'icon' => '<i class="la la-star-half-alt"></i>',
            'is_active' => request()->is('dashboard/reviews-i-wrote*'),
        ],
        'my_quiz_attempts' => [
            'name' => 'My Quiz',
            'icon' => '<i class="la la-question-circle-o"></i>',
            'is_active' => request()->is('dashboard/my-quiz-attempts*'),
        ],
        'training_sessions' => [
            'name' => 'My Training Sessions',
            'icon' => '<i class="la la-question-circle-o"></i>',
            'is_active' => request()->is('dashboard/my-sessions*'),
        ],
        'profile_settings' => [
            'name' => __t('settings'),
            'icon' => '<i class="la la-tools"></i>',
            'is_active' => request()->is('dashboard/settings*'),
        ],
    ]);

    if ($user->is_admin){
        $menu['admin'] = [
            'name' => __t('go_to_admin'),
            'icon' => '<i class="la la-cogs"></i>',
        ];
    }



    return apply_filters('dashboard_menu_items', $menu);
}


function course_edit_navs(){

    $nav_items = apply_filters('course_edit_nav_items', [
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
        'edit_course_pricing' => [
            'name' => __t('pricing'),
            'icon' => '<i class="la la-cart-arrow-down"></i>',
            'is_active' => request()->is('dashboard/courses/*/pricing'),
        ],
        'edit_course_drip' => [
            'name' => __t('drip'),
            'icon' => '<i class="la la-fill-drip"></i>',
            'is_active' => request()->is('dashboard/courses/*/drip'),
        ],

    ]);


    return $nav_items;
}
