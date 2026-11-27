<?php

namespace App\Services;

use App\Models\Training\TrainingAttendance;
use App\Models\Training\TrainingParticipant;
use App\Models\Training\TrainingSession;
use App\Models\Training\TrainingSessionDay;
use App\Models\User;
use App\Services\Training\AttendanceService;
use App\Support\Navigation;

/**
 * What to politely tell someone when they sign in: a live check-in (priority) and a short list of things waiting for them.
 * Built from the same data as My learning and the Manage counters, so there is nothing new to keep in step.
 */
class Nudges
{
    public const MAX_PENDING = 3;

    public function __construct(private readonly LearnerOverview $overview, private readonly AttendanceService $attendance) {}

    /** Admins can switch each kind off; learners can switch the pending list off for themselves (check-in stays on). */
    public static function pendingEnabled(User $user): bool
    {
        return ! get_option('lms_settings.nudge_pending_off') && ! $user->get_option('nudge_pending_off');
    }

    public static function checkinEnabled(): bool
    {
        return ! get_option('lms_settings.nudge_checkin_off');
    }

    /** @return array{checkins: list<array<string, mixed>>, watching: bool, pending: list<array<string, mixed>>, more: int} */
    public function for(User $user, bool $pollOnly = false): array
    {
        $check = self::checkinEnabled() ? $this->checkins($user) : ['live' => [], 'watching' => false];
        $pending = ($pollOnly || ! self::pendingEnabled($user)) ? [] : $this->pending($user);

        return ['checkins' => $check['live'], 'watching' => $check['watching'], 'pending' => array_slice($pending, 0, self::MAX_PENDING), 'more' => max(0, count($pending) - self::MAX_PENDING)];
    }

    /**
     * Today's sessions I am on and have not checked in to. "live" ones have a PIN that works right now; "watching" says some are still
     * waiting, so the page keeps asking until they are done.
     *
     * @return array{live: list<array<string, mixed>>, watching: bool}
     */
    public function checkins(User $user): array
    {
        $today = now()->toDateString();
        $days = TrainingSessionDay::whereBetween('date', [$today.' 00:00:00', $today.' 23:59:59'])
            ->whereIn('session_id', TrainingParticipant::where('user_id', $user->id)->select('session_id'))
            ->whereNotIn('id', TrainingAttendance::where('user_id', $user->id)->select('session_day_id'))->get();
        $sessions = TrainingSession::where('status', 'published')->whereIn('id', $days->pluck('session_id'))->get()->keyBy('id');

        $live = [];
        foreach ($days as $day) {
            $session = $sessions->get($day->session_id);
            if ($session && $this->attendance->pinIsLive($session)) {
                $live[] = ['id' => $session->id, 'title' => (string) $session->title, 'time' => $day->starts_at ? substr($day->starts_at, 0, 5) : null, 'url' => route('sessions.show', $session->id), 'post' => route('nudges.checkin', $session->id)];
            }
        }

        return ['live' => $live, 'watching' => $sessions->isNotEmpty()];
    }

    /** @return list<array{label: string, href: string, urgent: bool}> */
    private function pending(User $user): array
    {
        $today = $this->overview->for($user)['today'];
        $out = [];
        foreach ($today['due'] as $d) {
            $out[] = ['label' => $d['overdue'] ? __('ui.nudge.overdue', ['title' => $d['title']]) : trans_choice('ui.nudge.due', (int) $d['days_left'], ['title' => $d['title'], 'count' => (int) $d['days_left']]), 'href' => $d['href'], 'urgent' => (bool) $d['overdue']];
        }
        foreach ($today['surveys'] as $s) {
            $out[] = ['label' => trans_choice('ui.nudge.survey', $s['days_left'], ['title' => (string) $s['session']->title, 'count' => $s['days_left']]), 'href' => route('sessions.show', $s['session']->id), 'urgent' => $s['days_left'] <= 1];
        }
        foreach ([['enrollment_requests', 'enrollments.approve', 'enrollment_requests'], ['pending_courses', 'courses.approve', 'learning.reviews']] as [$key, $gate, $route]) {
            if (Navigation::allows($user, $gate) && ($n = Navigation::count($user, $key)) > 0) {
                $out[] = ['label' => trans_choice('ui.nudge.staff_'.$key, $n, ['count' => $n]), 'href' => route($route), 'urgent' => false];
            }
        }

        return $out;
    }
}
