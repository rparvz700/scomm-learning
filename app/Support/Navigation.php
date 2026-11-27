<?php

namespace App\Support;

use App\Models\Course;
use App\Models\Enroll;
use App\Models\LearningAssignment;
use App\Models\LearningRecord;
use App\Models\Training\TrainingMailBatch;
use App\Models\Training\TrainingSession;
use App\Models\Training\TrainingSessionDay;
use App\Models\User;
use App\Modules\ModuleRegistry;
use Illuminate\Support\Facades\Cache;

/**
 * The staff navigation, defined once: the "Manage" panel in the header, the mobile menu, the landing page of each group and the
 * Admin menu all read from here. Three groups: teach (instructors), lnd (L&D / HR managers), admin.
 *
 * An item: group, section, label (already translated), route, icon, gate, panel (order in the small panel, or null), badge (counter key), match (route patterns for "current page").
 * gate: null (everybody signed in), a permission name, or one of @instructor, @admin, @reports (has direct reports).
 * Modules add their own items through LearningModule::manageItems().
 */
class Navigation
{
    public const GROUPS = ['teach', 'lnd', 'admin'];

    /** Items shown in the panel per group (the rest are one click away on the landing page). */
    public const PANEL_MAX = 5;

    /** Does this person have this gate? */
    public static function allows(User $user, ?string $gate): bool
    {
        return match ($gate) {
            null => true,
            '@instructor' => $user->isInstructor(),
            '@admin' => $user->isAdmin(),
            '@reports' => $user->reports()->exists(),
            default => $user->can($gate),
        };
    }

    /** The groups this person has. A manager with only a team view has none (they use the team view in My learning). @return list<string> */
    public static function groups(User $user): array
    {
        $groups = [];
        if ($user->isInstructor()) {
            $groups[] = 'teach';
        }
        if ($user->can('assignments.manage') || $user->can('courses.approve') || $user->can('sessions.manage') || $user->can('content.manage') || $user->can('enrollments.approve')) {
            $groups[] = 'lnd';
        }
        if ($user->isAdmin()) {
            $groups[] = 'admin';
        }

        return $groups;
    }

    /** Every item of every installed module and the core, before permissions. @return list<array<string, mixed>> */
    private static function definitions(User $user): array
    {
        $items = [
            // Teach
            ['group' => 'teach', 'section' => 'courses', 'label' => __('ui.studio.title'), 'route' => 'studio.index', 'icon' => 'chalkboard-teacher', 'gate' => '@instructor', 'panel' => 1, 'match' => ['studio.*', 'my_courses', 'edit_course_*']],
            ['group' => 'teach', 'section' => 'courses', 'label' => __('ui.studio.new_course'), 'route' => 'create_course', 'icon' => 'plus', 'gate' => '@instructor', 'panel' => 3],
            ['group' => 'teach', 'section' => 'courses', 'label' => __('ui.studio.import'), 'route' => 'studio.import', 'icon' => 'upload', 'gate' => '@instructor', 'panel' => 4],
            ['group' => 'teach', 'section' => 'learners', 'label' => __('ui.inst.assignments'), 'route' => 'courses_has_assignments', 'icon' => 'tasks', 'gate' => '@instructor'],
            ['group' => 'teach', 'section' => 'learners', 'label' => __('ui.inst.quiz_attempts'), 'route' => 'courses_has_quiz', 'icon' => 'clipboard-list', 'gate' => '@instructor'],
            ['group' => 'teach', 'section' => 'learners', 'label' => __('ui.inst.discussions'), 'route' => 'instructor_discussions', 'icon' => 'comments', 'gate' => '@instructor'],
            ['group' => 'teach', 'section' => 'feedback', 'label' => __('ui.inst.course_reviews'), 'route' => 'my_courses_reviews', 'icon' => 'star', 'gate' => '@instructor', 'panel' => 5],

            // L&D: learning
            ['group' => 'lnd', 'section' => 'learning', 'label' => __('ui.learning.assignments_title'), 'route' => 'learning.assignments', 'icon' => 'tasks', 'gate' => 'assignments.manage', 'panel' => 1],
            ['group' => 'lnd', 'section' => 'learning', 'label' => __('ui.paths.manage'), 'route' => 'learning.paths', 'icon' => 'route', 'gate' => 'courses.approve'],
            ['group' => 'lnd', 'section' => 'learning', 'label' => __('ui.inst.enrolment_requests'), 'route' => 'enrollment_requests', 'icon' => 'user-check', 'gate' => 'enrollments.approve', 'badge' => 'enrollment_requests'],
            ['group' => 'lnd', 'section' => 'learning', 'label' => __('ui.studio.reviews'), 'route' => 'learning.reviews', 'icon' => 'clipboard-check', 'gate' => 'courses.approve', 'panel' => 2, 'badge' => 'pending_courses'],
            ['group' => 'lnd', 'section' => 'learning', 'label' => __('ui.career.skills_title'), 'route' => 'learning.skills', 'icon' => 'tags', 'gate' => 'courses.approve'],
            ['group' => 'lnd', 'section' => 'learning', 'label' => __('ui.career.report_title'), 'route' => 'learning.career_report', 'icon' => 'bullseye', 'gate' => 'reports.view'],
            ['group' => 'lnd', 'section' => 'learning', 'label' => __('ui.learning.compliance_title'), 'route' => 'learning.compliance', 'icon' => 'shield-alt', 'gate' => 'reports.view', 'panel' => 3, 'badge' => 'overdue'],
            ['group' => 'lnd', 'section' => 'people', 'label' => __('ui.learning.team_title'), 'route' => 'learning.team', 'icon' => 'users', 'gate' => '@reports'],

            // L&D: portal content (news, pages, media, categories, course catalogue)
            ['group' => 'lnd', 'section' => 'content', 'label' => __('ui.admin.courses'), 'route' => 'admin_courses', 'icon' => 'book', 'gate' => 'content.manage', 'match' => ['admin_courses']],
            ['group' => 'lnd', 'section' => 'content', 'label' => __('ui.admin.posts'), 'route' => 'posts', 'icon' => 'newspaper', 'gate' => 'content.manage', 'match' => ['posts', 'create_post', 'edit_post']],
            ['group' => 'lnd', 'section' => 'content', 'label' => __('ui.admin.pages'), 'route' => 'pages', 'icon' => 'file-alt', 'gate' => 'content.manage', 'match' => ['pages', 'create_page', 'edit_page']],
            ['group' => 'lnd', 'section' => 'content', 'label' => __('ui.admin.media'), 'route' => 'media_manager', 'icon' => 'images', 'gate' => 'content.manage', 'match' => ['media_manager']],
            ['group' => 'lnd', 'section' => 'content', 'label' => __('ui.admin.categories'), 'route' => 'category_index', 'icon' => 'folder', 'gate' => 'content.manage', 'match' => ['category_*']],
        ];

        foreach (app(ModuleRegistry::class)->all() as $module) {
            foreach ($module->manageItems($user) as $item) {
                $items[] = $item;
            }
        }

        // Admin
        return array_merge($items, [
            ['group' => 'admin', 'section' => 'overview', 'label' => __('ui.admin.dashboard'), 'route' => 'manage', 'params' => ['group' => 'admin'], 'icon' => 'chart-line', 'gate' => '@admin', 'panel' => 1, 'match' => ['manage']],
            ['group' => 'admin', 'section' => 'people', 'label' => __('ui.people.title'), 'route' => 'people', 'icon' => 'users', 'gate' => '@admin', 'panel' => 2, 'match' => ['people']],
            ['group' => 'admin', 'section' => 'people', 'label' => __('ui.org.title'), 'route' => 'org.index', 'icon' => 'sitemap', 'gate' => '@admin', 'panel' => 3, 'match' => ['org.*']],
            ['group' => 'admin', 'section' => 'people', 'label' => __('ui.roles.title'), 'route' => 'roles.index', 'icon' => 'shield-alt', 'gate' => '@admin', 'match' => ['roles.*']],
            ['group' => 'admin', 'section' => 'system', 'label' => __('ui.admin.settings'), 'route' => 'general_settings', 'icon' => 'cog', 'gate' => '@admin', 'panel' => 5, 'match' => ['general_settings']],
            ['group' => 'admin', 'section' => 'system', 'label' => __('ui.admin.lms_settings'), 'route' => 'lms_settings', 'icon' => 'sliders-h', 'gate' => '@admin', 'match' => ['lms_settings']],
        ]);
    }

    /**
     * What this person may use in a group, in order, each with its href and whether it is the current page.
     *
     * @return list<array<string, mixed>>
     */
    public static function items(User $user, string $group): array
    {
        $out = [];
        foreach (self::definitions($user) as $item) {
            if ($item['group'] !== $group || ! self::allows($user, $item['gate'] ?? null)) {
                continue;
            }
            $patterns = $item['match'] ?? [$item['route']];
            $out[] = $item + ['href' => route($item['route'], $item['params'] ?? []), 'active' => request()->routeIs(...$patterns), 'panel' => null, 'badge' => null];
        }

        return $out;
    }

    /** The few links for the small panel, with live counts. @return list<array<string, mixed>> */
    public static function panel(User $user, string $group): array
    {
        $items = collect(self::items($user, $group))->filter(fn ($i) => $i['panel'])->sortBy('panel')->take(self::PANEL_MAX)->values();

        return $items->map(fn ($i) => $i + ['count' => $i['badge'] ? self::count($user, $i['badge']) : 0])->all();
    }

    /** All of a group's items sorted into sections (the landing page). @return array<string, list<array<string, mixed>>> */
    public static function sections(User $user, string $group): array
    {
        $sections = [];
        foreach (self::items($user, $group) as $item) {
            $sections[$item['section']][] = $item + ['count' => $item['badge'] ? self::count($user, $item['badge']) : 0];
        }

        return $sections;
    }

    /** Quick actions: the primary things people in a group do. @return list<array{label: string, href: string, icon: string}> */
    public static function quickActions(User $user, string $group): array
    {
        $wanted = ['teach' => ['create_course', 'studio.import'], 'lnd' => ['learning.assignments', 'sessions.create'], 'admin' => ['people', 'org.index']][$group] ?? [];
        $byRoute = collect(self::items($user, $group))->keyBy('route');

        return collect($wanted)->map(fn ($r) => $byRoute->get($r))->filter()->map(fn ($i) => ['label' => $i['label'], 'href' => $i['href'], 'icon' => $i['icon']])->values()->all();
    }

    /**
     * The "to do" strip of a group: a count and a link into the matching list. Counts are cached for a minute.
     *
     * @return list<array{key: string, label: string, count: int, href: string, icon: string}>
     */
    public static function todo(User $user, string $group): array
    {
        $defs = [
            'teach' => [
                ['draft_courses', 'studio.index', 'edit', '@instructor'],
            ],
            'lnd' => [
                ['enrollment_requests', 'enrollment_requests', 'user-check', 'enrollments.approve'],
                ['pending_courses', 'learning.reviews', 'clipboard-check', 'courses.approve'],
                ['overdue', 'learning.compliance', 'exclamation-triangle', 'reports.view'],
                ['sessions_today', 'sessions.index', 'calendar-check', 'sessions.manage'],
                ['surveys_closing', 'sessions.reports', 'clipboard-list', 'sessions.manage'],
                ['mail_drafts', 'sessions.manager_mail', 'envelope', 'sessions.manage'],
                ['no_trainer', 'sessions.index', 'user-slash', 'sessions.manage'],
                ['unpublished_courses', 'admin_courses', 'book', 'content.manage'],
            ],
            'admin' => [
                ['inactive_accounts', 'people', 'user-lock', '@admin'],
                ['no_manager', 'people', 'sitemap', '@admin'],
                ['unpublished_courses', 'admin_courses', 'book', '@admin'],
            ],
        ][$group] ?? [];

        $out = [];
        foreach ($defs as [$key, $route, $icon, $gate]) {
            if (self::allows($user, $gate)) {
                $out[] = ['key' => $key, 'label' => __('ui.manage.todo_'.$key), 'count' => self::count($user, $key), 'href' => route($route), 'icon' => $icon];
            }
        }

        return $out;
    }

    /** One counter, cached for a minute per person. */
    public static function count(User $user, string $key): int
    {
        return (int) Cache::remember('manage-count:'.$key.':'.$user->id, 60, fn () => match ($key) {
            'enrollment_requests' => Enroll::where('status', 'pending')->count(),
            'draft_courses' => Course::where('user_id', $user->id)->where('status', 0)->count(),
            'pending_courses' => Course::where('status', 2)->count(),
            'overdue' => LearningRecord::whereIn('status', [LearningRecord::NOT_STARTED, LearningRecord::IN_PROGRESS])->whereIn('assignment_id', LearningAssignment::where('due_at', '<', now())->select('id'))->count(),
            'sessions_today' => TrainingSessionDay::whereBetween('date', [now()->toDateString().' 00:00:00', now()->toDateString().' 23:59:59'])->distinct()->count('session_id'),
            'surveys_closing' => TrainingSession::where('status', 'published')->whereBetween('survey_expiry', [now()->toDateString(), now()->addDays(3)->toDateString()])->count(),
            'mail_drafts' => TrainingMailBatch::where('status', 'draft')->count(),
            'no_trainer' => TrainingSession::where('status', 'published')->whereNull('trainer_id')->where('starts_at', '>=', now())->count(),
            'inactive_accounts' => User::where('active_status', '!=', User::STATUS_ACTIVE)->count(),
            'no_manager' => User::where('active_status', User::STATUS_ACTIVE)->whereNull('manager_id')->count(),
            'unpublished_courses' => Course::where('status', 0)->count(),
            default => 0,
        });
    }
}
