<?php

namespace App\Services\Achievements;

/**
 * The badges, the levels and the point values: one place, no database. Texts are in lang/ui.php (ui.badges.<key>.name / .how).
 * A badge is earned when stats[stat] reaches its target; progress is shown as "current of target".
 */
class Catalogue
{
    /** point values per kind of event */
    public const POINTS = [
        'course' => 100, 'course_early' => 20, 'path' => 200, 'session' => 50, 'session_day' => 30, 'survey' => 20, 'quiz' => 30, 'streak_week' => 10,
    ];

    /** level key => points needed (ascending) */
    public const LEVELS = ['starter' => 0, 'explorer' => 100, 'practitioner' => 300, 'specialist' => 700, 'expert' => 1500, 'master' => 3000];

    /** badge key => [group, icon, stat, target] */
    public const BADGES = [
        'first_step' => ['getting_going', 'seedling', 'started', 1],
        'finisher' => ['getting_going', 'flag-checkered', 'completed_courses', 1],
        'certified' => ['getting_going', 'certificate', 'certificates', 1],
        'streak_4' => ['consistency', 'fire', 'streak_longest', 4],
        'streak_12' => ['consistency', 'fire-alt', 'streak_longest', 12],
        'finisher_5' => ['volume', 'medal', 'completed_courses', 5],
        'finisher_10' => ['volume', 'award', 'completed_courses', 10],
        'finisher_25' => ['volume', 'trophy', 'completed_courses', 25],
        'path_walker' => ['paths', 'route', 'paths_completed', 1],
        'path_master' => ['paths', 'map-signs', 'paths_completed', 3],
        'session_regular' => ['sessions', 'chalkboard-teacher', 'session_days', 3],
        'always_there' => ['sessions', 'user-check', 'session_days', 10],
        'feedback_giver' => ['feedback', 'comment-dots', 'surveys_sent', 5],
        'quiz_ace' => ['quality', 'bullseye', 'quiz_best', 90],
        'on_time' => ['timeliness', 'clock', 'on_time', 1],
    ];

    /** @return array{key: string, points: int, next_key: string|null, next_at: int|null, percent: int} */
    public static function level(int $points): array
    {
        $current = 'starter';
        $next = null;
        foreach (self::LEVELS as $key => $needs) {
            if ($points >= $needs) {
                $current = $key;
            } else {
                $next = [$key, $needs];
                break;
            }
        }
        $from = self::LEVELS[$current];

        return [
            'key' => $current, 'points' => $points, 'next_key' => $next[0] ?? null, 'next_at' => $next[1] ?? null,
            'percent' => $next ? (int) floor(($points - $from) * 100 / max(1, $next[1] - $from)) : 100,
        ];
    }
}
