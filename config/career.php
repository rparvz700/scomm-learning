<?php

/* The career goal finder. The lists below are the answers of the questionnaire (translated as ui.career.<list>_<key>); skill areas are data L&D maintain. */
return [
    'families' => ['operations', 'sales', 'finance', 'hr', 'it', 'engineering', 'service', 'management', 'other'],
    'experience' => ['lt1' => 0.5, '1to3' => 2, '3to7' => 5, 'gt7' => 10],        // answer => years used for the level fit
    'directions' => ['grow', 'lead', 'move', 'specialist', 'unsure'],
    'weekly_hours' => ['1' => 1, '3' => 3, '5' => 5, '8' => 8],                      // answer => hours a week used for the length fit
    'goal_types' => ['roles', 'topics'],
    'levels' => ['starter', 'builder', 'advanced'],

    /* How a path is scored (points add up to 100). */
    'weights' => ['skills' => 40, 'direction' => 25, 'level' => 15, 'family' => 10, 'time' => 10],
    'min_score' => 40,          // below this a path is not suggested
    'max_paths' => 3,
    'max_courses' => 5,
    'strong' => 70,             // match labels: strong from here, good from `good`, otherwise partial
    'good' => 55,
    'max_skill_areas' => 3,
    /* Keywords (word starts, matched in the title, short description and category) that suggest a skill area for a course. */
    'keywords' => [
        'leadership' => ['leader', 'manager', 'people management', 'management skills', 'good to great', 'drive'],
        'communication' => ['communicat', 'talk to', 'speaking', 'speak', 'writing', 'english', 'words that', 'persuasion', 'presentation', 'listening'],
        'data' => ['data', 'excel', 'analytic', 'statistic', 'spreadsheet'],
        'customer' => ['customer', 'client', 'service excellence', 'support'],
        'projects' => ['project', 'getting things done', 'agile', 'scrum', 'planning'],
        'digital' => ['artificial intelligence', 'digital', ' ai ', 'ai)', 'ai,', 'with ai', 'co-intelligence', 'automation', 'cyber'],
        'compliance' => ['code of conduct', 'compliance', 'policy', 'safety', 'ethic', 'anti-', 'harassment'],
        'finance' => ['finance', 'financial', 'rich dad', 'money', 'budget', 'invest', 'accounting'],
        'sales' => ['sales', 'selling', 'negotiat', 'persuade'],
        'technical' => ['technical', 'engineering', 'software', 'network', 'infrastructure'],
        'personal' => ['habit', 'mindset', 'productiv', 'self-', 'kaizen', 'stress', 'success', 'time management', 'mind management', 'problem solving', 'giant within', 'mountain is you', 'psychology', 'motivation', 'book summary'],
    ],
    'weeks_comfortable' => 12,  // a path that fits the weekly time within this many weeks scores full marks for length
];
