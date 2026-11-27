<?php

namespace App\Modules;

use App\Contracts\LearningModule;
use App\Models\Training\SessionAnnouncement;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

/** Live training sessions: calendar, attendance and the learning-impact survey that follows a session. */
class TrainingModule implements LearningModule
{
    public function key(): string
    {
        return 'training';
    }

    public function name(): string
    {
        return __('ui.sessions.title');
    }

    public function navigation(User $user): array
    {
        // learners reach their sessions in My learning; staff tools are in Manage (manageItems). Open announcements and a manager's team calendar get a header link.
        // one "Sessions" entry: open announcements and, for a line manager, the team calendar are tabs of that page
        $open = Cache::remember('announcements-open', 60, fn () => SessionAnnouncement::openNow()->exists());
        $manager = Cache::remember('has-reports:'.$user->id, 300, fn () => $user->reports()->exists());
        if (! $open && ! $manager) {
            return [];
        }

        return [['label' => __('ui.ann.nav_label'), 'href' => $open ? route('sessions.open') : route('sessions.team'), 'active' => request()->routeIs('sessions.open', 'sessions.team', 'sessions.announcement.*')]];
    }

    public function manageItems(User $user): array
    {
        $item = fn (string $label, string $route, string $icon, ?int $panel = null, ?string $badge = null, array $match = []) => [
            'group' => 'lnd', 'section' => 'sessions', 'label' => __($label), 'route' => $route, 'icon' => $icon, 'gate' => 'sessions.manage', 'panel' => $panel, 'badge' => $badge, 'match' => $match ?: [$route],
        ];

        return [
            $item('ui.sessions.title', 'sessions.index', 'calendar-alt', 4, 'sessions_today', ['sessions.index', 'sessions.show', 'sessions.edit', 'sessions.participants', 'sessions.attendance*']),
            $item('ui.sessions.view_calendar', 'sessions.calendar', 'calendar'),
            $item('ui.sessions.create', 'sessions.create', 'plus'),
            $item('ui.sessions.reports', 'sessions.reports', 'chart-bar', 5),
            $item('ui.sessions.trainers', 'sessions.trainers', 'user-tie'),
            $item('ui.ann.list_title', 'sessions.announcements', 'bullhorn', null, null, ['sessions.announcements', 'sessions.announce*', 'sessions.interests*']),
            $item('ui.sessions.questions', 'sessions.questions', 'question-circle', null, null, ['sessions.questions*']),
            $item('ui.sessions.kpis', 'sessions.kpis', 'chart-line', null, null, ['sessions.kpis*']),
            $item('ui.sessions.manager_mail', 'sessions.manager_mail', 'envelope', null, 'mail_drafts', ['sessions.manager_mail*']),
        ];
    }

    public function itemTypes(): array
    {
        return ['session', 'survey'];
    }
}
