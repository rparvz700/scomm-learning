<?php

return [
    /* Which sections the Home page shows, in this order. Modules add their own widgets (SQuiz later) through the HomeWidgets registry. */
    'order' => ['pulse', 'open_sessions', 'leaderboard', 'sessions', 'trending', 'career', 'reviews', 'squiz', 'news'],

    /* Never show numbers about fewer people than this (keeps small groups anonymous). */
    'min_group' => 5,

    /* Sections that sit side by side when they follow each other. */
    'half' => ['leaderboard', 'sessions'],

    'leaderboard_size' => 5,
    'sessions_count' => 4,
    'trending_days' => 14,
    'trending_count' => 8,
    'news_count' => 3,

    /* A review appears on Home when it is good, long enough to say something, and there are enough of them. */
    'review_min_rating' => 4,
    'review_min_length' => 40,
    'review_count' => 3,

    'cache_seconds' => 300,
];
