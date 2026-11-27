<?php

namespace App\Http\Controllers\Training;

use App\Http\Controllers\Controller;
use App\Models\Training\SessionAnnouncement;
use App\Models\Training\SessionInterest;
use App\Models\Training\TrainingParticipant;
use App\Models\Training\TrainingSession;
use App\Models\User;
use App\Services\Training\AnnouncementException;
use App\Services\Training\AnnouncementLetter;
use App\Services\Training\AnnouncementService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** People: see sessions announced to them, show interest, and (for line managers) see which of the team's sessions are confirmed. */
class InterestController extends Controller
{
    public function __construct(private readonly AnnouncementService $service) {}

    public function open()
    {
        $user = Auth::user();
        $mine = SessionInterest::with(['session', 'announcement'])->where('user_id', $user->id)->whereIn('status', ['interested', 'waitlisted', 'declined'])->latest('id')->limit(50)->get()
            ->reject(fn (SessionInterest $i) => $i->announcement?->status === 'cancelled');

        return view('themes.summit.sessions.open', ['open' => $this->service->openFor($user), 'mine' => $mine]);
    }

    public function show(int $id)
    {
        $user = Auth::user();
        $announcement = SessionAnnouncement::with(['session.days', 'session.trainer', 'session.speakers', 'files'])->where('session_id', $id)->firstOrFail();
        $this->authorizeView($announcement, $user);
        $announcement->setRelation('files', $announcement->files->filter(fn ($f) => Storage::disk('local')->exists($f->path))->values());   // a file that has gone missing is left out instead of showing a broken picture
        $interest = SessionInterest::where('announcement_id', $announcement->id)->where('user_id', $user->id)->first();
        $joined = TrainingParticipant::where('session_id', $id)->where('user_id', $user->id)->exists();

        return view('themes.summit.sessions.announcement', [
            'announcement' => $announcement, 'session' => $announcement->session, 'interest' => $interest, 'joined' => $joined,
            'open' => $announcement->isOpen(), 'left' => $announcement->seatsLeft(), 'preview' => $user->can('sessions.manage') && ! $announcement->reaches($user),
        ]);
    }

    public function store(Request $request, int $id): RedirectResponse
    {
        $request->validate(['note' => ['nullable', 'string', 'max:500']]);
        $announcement = SessionAnnouncement::where('session_id', $id)->firstOrFail();
        try {
            $this->service->express($announcement, Auth::user(), $request->input('note'));
        } catch (AnnouncementException $e) {
            return back()->with('error', __('ui.ann.err_'.$e->reason));
        }

        return back()->with('success', __('ui.ann.interest_saved'));
    }

    public function withdraw(int $id): RedirectResponse
    {
        $announcement = SessionAnnouncement::where('session_id', $id)->firstOrFail();
        try {
            $this->service->withdraw($announcement, Auth::user());
        } catch (AnnouncementException $e) {
            return back()->with('error', __('ui.ann.err_'.$e->reason));
        }

        return back()->with('success', __('ui.ann.interest_withdrawn'));
    }

    /** A file attached to the announcement, for the people it reaches (and L&D). Pictures are shown in the page; other files download. */
    public function file(int $id, int $fileId): StreamedResponse
    {
        $announcement = SessionAnnouncement::where('session_id', $id)->firstOrFail();
        $this->authorizeView($announcement, Auth::user());
        $file = $announcement->files()->findOrFail($fileId);
        abort_unless(Storage::disk('local')->exists($file->path), 404);

        if (str_starts_with((string) $file->mime, 'image/') && ! request()->boolean('download')) {
            return Storage::disk('local')->response($file->path, $file->name, ['X-Content-Type-Options' => 'nosniff', 'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'"], 'inline');
        }

        return Storage::disk('local')->download($file->path, $file->name);
    }

    /** The announcement as a PDF letter. */
    public function pdf(int $id)
    {
        $announcement = SessionAnnouncement::with(['session.trainer', 'session.days', 'session.speakers', 'files'])->where('session_id', $id)->firstOrFail();
        $this->authorizeView($announcement, Auth::user());
        $letter = AnnouncementLetter::build($announcement);
        $cover = $letter['cover'];
        $coverData = $cover && $cover->size <= 3 * 1024 * 1024 ? 'data:'.($cover->mime ?: 'image/png').';base64,'.base64_encode((string) Storage::disk('local')->get($cover->path)) : null;

        return Pdf::loadView('pdf.announcement', ['letter' => $letter, 'coverData' => $coverData])->setPaper('a4', 'portrait')->download('announcement-'.$id.'.pdf');
    }

    /** The sessions a line manager's team is confirmed for: one month at a time, or the whole year as twelve small calendars. */
    public function team(Request $request)
    {
        $user = Auth::user();
        $team = User::where('manager_id', $user->id)->orderBy('name')->get(['id', 'name', 'email', 'emp_id']);
        $view = $request->query('view') === 'year' ? 'year' : 'month';
        $month = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $request->query('month')) ? Carbon::createFromFormat('Y-m-d', $request->query('month').'-01')->startOfDay() : now()->startOfMonth();
        $year = (int) $request->query('year', $month->year);
        $year = $year >= 2000 && $year <= 2100 ? $year : now()->year;

        $from = $view === 'year' ? Carbon::create($year, 1, 1)->startOfDay() : $month->copy()->startOfMonth();
        $to = $view === 'year' ? Carbon::create($year, 12, 31)->endOfDay() : $month->copy()->endOfMonth()->endOfDay();

        $rows = collect();
        if ($team->isNotEmpty()) {
            $joined = TrainingParticipant::whereIn('user_id', $team->pluck('id'))->get(['session_id', 'user_id'])->groupBy('session_id');
            $sessions = TrainingSession::with('days')->where('status', 'published')->whereIn('id', $joined->keys())
                ->whereRaw('coalesce(ends_at, starts_at) >= ?', [$from])->where('starts_at', '<=', $to)->orderBy('starts_at')->get();
            $rows = $sessions->map(fn (TrainingSession $s) => ['session' => $s, 'people' => $team->whereIn('id', $joined[$s->id]->pluck('user_id'))->values()]);
        }

        return view('themes.summit.sessions.team', [
            'team' => $team, 'rows' => $rows, 'month' => $month, 'view' => $view, 'year' => $year,
            'prev' => $month->copy()->subMonth()->format('Y-m'), 'next' => $month->copy()->addMonth()->format('Y-m'),
            'calendar' => $view === 'year' ? $this->yearCalendar($rows, $year) : [],
        ]);
    }

    /**
     * Twelve months of day cells for the year view: each day lists the sessions (with the team members) that fall on it.
     *
     * @param  Collection<int, array{session: TrainingSession, people: Collection<int, User>}>  $rows
     * @return list<array{month: Carbon, lead: int, days: array<int, list<array{title: string, people: string}>>}>
     */
    private function yearCalendar($rows, int $year): array
    {
        $byDay = [];
        foreach ($rows as $row) {
            $s = $row['session'];
            $dates = $s->days->isNotEmpty() ? $s->days->map(fn ($d) => Carbon::parse($d->date)->toDateString())->all() : [];
            if ($dates === [] && $s->starts_at) {
                foreach (CarbonPeriod::create($s->starts_at->copy()->startOfDay(), ($s->ends_at ?? $s->starts_at)->copy()->startOfDay()) as $d) {
                    $dates[] = $d->toDateString();
                }
            }
            foreach (array_unique($dates) as $date) {
                $byDay[$date][] = ['title' => (string) $s->title, 'people' => $row['people']->pluck('name')->implode(', ')];
            }
        }

        $months = [];
        for ($m = 1; $m <= 12; $m++) {
            $first = Carbon::create($year, $m, 1);
            $days = [];
            for ($d = 1; $d <= $first->daysInMonth; $d++) {
                $days[$d] = $byDay[$first->copy()->day($d)->toDateString()] ?? [];
            }
            $months[] = ['month' => $first, 'lead' => $first->dayOfWeekIso - 1, 'days' => $days];   // weeks start on Monday
        }

        return $months;
    }

    private function authorizeView(SessionAnnouncement $announcement, User $user): void
    {
        $manager = $user->can('sessions.manage');
        $has = SessionInterest::where('announcement_id', $announcement->id)->where('user_id', $user->id)->exists();
        abort_unless($manager || ($announcement->status !== 'draft' && ($has || $announcement->reaches($user))), 404);
    }
}
