<?php

namespace App\Http\Controllers\Training;

use App\Http\Controllers\Controller;
use App\Models\Training\TrainingAttendance;
use App\Models\Training\TrainingParticipant;
use App\Models\Training\TrainingSession;
use App\Models\Training\TrainingSessionDay;
use App\Models\User;
use App\Services\Training\AttendanceService;
use App\Services\Training\CheckInException;
use App\Services\Training\SurveyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

/** Live sessions: learners see the ones they are enrolled in; L&D (sessions.manage) sees all of them; a session's trainer sees their own. */
class SessionController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $manager = $user->can('sessions.manage');
        // learners (and trainers) find their sessions in My learning; this list is the staff view
        if (! $manager) {
            return redirect()->route('enrolled_courses', ['tab' => 'sessions']);
        }
        $when = $request->query('when') === 'past' ? 'past' : 'upcoming';
        $mineOnly = $request->boolean('mine');

        $sessions = TrainingSession::query()
            ->visibleTo($user, $mineOnly)
            ->when($request->filled('q'), fn ($q) => $q->where('title', 'like', '%'.str_replace(['%', '_'], ['\%', '\_'], (string) $request->query('q')).'%'))
            ->when($when === 'upcoming', fn ($q) => $q->whereRaw('coalesce(ends_at, starts_at) >= ?', [now()])->orderBy('starts_at'))
            ->when($when === 'past', fn ($q) => $q->whereRaw('coalesce(ends_at, starts_at) < ?', [now()])->orderByDesc('starts_at'))
            ->with('trainer')
            ->paginate(18)->withQueryString();

        $counts = TrainingParticipant::whereIn('session_id', $sessions->pluck('id'))->selectRaw('session_id, count(*) as n')->groupBy('session_id')->pluck('n', 'session_id');
        $mine = TrainingParticipant::where('user_id', $user->id)->whereIn('session_id', $sessions->pluck('id'))->pluck('session_id')->flip();

        return view('themes.summit.sessions.index', compact('sessions', 'when', 'manager', 'mineOnly', 'counts', 'mine'));
    }

    /**
     * The session calendar at three scales: one month (a day grid), a quarter (three small months and their sessions) or a year (twelve small months).
     * `month=YYYY-MM` is the anchor for all of them; `view` is month | quarter | year.
     */
    public function calendar(Request $request)
    {
        $user = Auth::user();
        $manager = $user->can('sessions.manage');
        $mineOnly = $request->boolean('mine');
        $view = in_array($request->query('view'), ['month', 'quarter', 'year'], true) ? (string) $request->query('view') : 'month';
        $anchor = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $request->query('month')) ? Carbon::createFromFormat('Y-m-d', $request->query('month').'-01')->startOfDay() : now()->startOfMonth();

        // what to draw and how far the arrows move
        [$step, $months] = match ($view) {
            'year' => [12, collect(range(0, 11))->map(fn ($i) => $anchor->copy()->startOfYear()->addMonths($i))],
            'quarter' => [3, collect(range(0, 2))->map(fn ($i) => $anchor->copy()->firstOfQuarter()->addMonths($i))],
            default => [1, collect([$anchor->copy()])],
        };
        $rangeStart = $view === 'month' ? $anchor->copy()->startOfWeek(Carbon::SUNDAY) : $months->first()->copy()->startOfMonth();
        $rangeEnd = $view === 'month' ? $anchor->copy()->endOfMonth()->endOfWeek(Carbon::SATURDAY) : $months->last()->copy()->endOfMonth();
        $byDate = $this->sessionsByDate(TrainingSession::query()->visibleTo($user, $mineOnly)->get()->keyBy('id'), $rangeStart, $rangeEnd);

        $weeks = [];
        if ($view === 'month') {
            // every day of the grid, cut into weeks of seven (the grid always starts on a Sunday and ends on a Saturday)
            $days = [];
            for ($d = $rangeStart->copy(); $d->lte($rangeEnd); $d->addDay()) {
                $days[] = $d->copy();
            }
            $weeks = array_chunk($days, 7);
        }
        $current = match ($view) {
            'year' => now()->startOfYear(), 'quarter' => now()->firstOfQuarter(), default => now()->startOfMonth(),
        };
        $anchorStart = match ($view) {
            'year' => $anchor->copy()->startOfYear(), 'quarter' => $anchor->copy()->firstOfQuarter(), default => $anchor->copy(),
        };

        return view('themes.summit.sessions.calendar', [
            'view' => $view, 'month' => $anchor, 'months' => $months, 'weeks' => $weeks, 'byDate' => $byDate, 'manager' => $manager, 'mineOnly' => $mineOnly,
            'prev' => $anchorStart->copy()->subMonths($step)->format('Y-m'), 'next' => $anchorStart->copy()->addMonths($step)->format('Y-m'), 'thisPeriod' => $current->format('Y-m'),
            'anchorStart' => $anchorStart,
        ]);
    }

    /**
     * Sessions by date between two dates: each session day, and for sessions without day rows every date from start to end.
     *
     * @param  Collection<int|string, TrainingSession>  $sessions
     * @return array<string, list<array{session: TrainingSession, time: string|null, end: string|null}>>
     */
    private function sessionsByDate($sessions, Carbon $from, Carbon $to): array
    {
        $byDate = [];
        foreach (TrainingSessionDay::whereBetween('date', [$from->toDateString().' 00:00:00', $to->toDateString().' 23:59:59'])->whereIn('session_id', $sessions->keys())->orderBy('starts_at')->get() as $day) {
            $byDate[$day->date->toDateString()][] = ['session' => $sessions[$day->session_id], 'time' => $day->starts_at ? substr($day->starts_at, 0, 5) : null, 'end' => $day->ends_at ? substr($day->ends_at, 0, 5) : null];
        }
        // a session without day rows still shows on the dates between its start and end
        $withDays = TrainingSessionDay::whereIn('session_id', $sessions->keys())->distinct()->pluck('session_id')->flip();
        foreach ($sessions as $session) {
            if ($withDays->has($session->id) || ! $session->starts_at) {
                continue;
            }
            $end = ($session->ends_at ?? $session->starts_at)->copy()->startOfDay();
            for ($d = $session->starts_at->copy()->startOfDay(); $d->lte($end) && $d->lte($to); $d->addDay()) {
                if ($d->gte($from)) {
                    $byDate[$d->toDateString()][] = ['session' => $session, 'time' => $d->isSameDay($session->starts_at) ? $session->starts_at->format('H:i') : null, 'end' => $d->isSameDay($end) && $session->ends_at ? $session->ends_at->format('H:i') : null];
                }
            }
        }

        return $byDate;
    }

    public function checkIn(Request $request, int $id, AttendanceService $service): RedirectResponse
    {
        $request->validate(['pin' => ['required', 'digits:6']]);
        $session = TrainingSession::findOrFail($id);
        try {
            $service->checkIn($session, Auth::user(), (string) $request->input('pin'));
        } catch (CheckInException $e) {
            return back()->withErrors(['pin' => __('ui.sessions.checkin_'.$e->reason)]);
        }

        return back()->with('success', __('ui.sessions.checkin_done'));
    }

    /** Which survey buttons this person gets on the session page: participant and/or manager, each with its window state. @return array<string, string> */
    private function surveyLinks(TrainingSession $session, User $user, bool $enrolled): array
    {
        $surveys = app(SurveyService::class);
        $links = [];
        if ($session->status === 'published' && $enrolled && $session->survey_expiry) {
            $own = $surveys->submissionFor($session, $user, 'participant');
            $links['participant'] = $own?->isDone() ? 'done' : $surveys->windowState($session, 'participant');
        }
        if ($session->status === 'published' && $session->manager_survey_expiry && $surveys->team($session, $user)->isNotEmpty()) {
            $own = $surveys->submissionFor($session, $user, 'manager');
            $links['team'] = $own?->isDone() ? 'done' : $surveys->windowState($session, 'manager');
        }

        return $links;
    }

    public function show(int $id)
    {
        $user = Auth::user();
        $session = TrainingSession::with(['days', 'trainer'])->findOrFail($id);
        $enrolled = TrainingParticipant::where('session_id', $session->id)->where('user_id', $user->id)->exists();
        $manager = $user->can('sessions.manage') || $session->isTrainedBy($user);
        abort_unless($session->status !== 'draft' && ($enrolled || $manager) || $user->can('sessions.manage'), 404);

        $attended = $enrolled ? $session->attendedDays($user->id) : [];
        $roster = null;
        if ($manager) {
            $roster = TrainingParticipant::with('user')->where('session_id', $session->id)->get()->sortBy(fn ($p) => $p->user->name)->values();
            $days = TrainingAttendance::whereIn('session_day_id', $session->days->pluck('id'))->selectRaw('user_id, count(*) as n')->groupBy('user_id')->pluck('n', 'user_id');
        }

        return view('themes.summit.sessions.show', ['session' => $session, 'enrolled' => $enrolled, 'manager' => $manager, 'attended' => $attended, 'roster' => $roster, 'dayCounts' => $days ?? collect(), 'survey' => $this->surveyLinks($session, $user, $enrolled), 'todayDay' => $enrolled ? $session->days->first(fn ($d) => $d->date->isToday()) : null]);
    }
}
