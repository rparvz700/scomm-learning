<?php

namespace App\Http\Controllers\Training;

use App\Http\Controllers\Controller;
use App\Models\Training\TrainingAttendance;
use App\Models\Training\TrainingParticipant;
use App\Models\Training\TrainingSession;
use App\Models\Training\TrainingSessionDay;
use App\Models\Training\TrainingTrainer;
use App\Models\User;
use App\Notifications\LearningNotice;
use App\Services\Training\AttendanceService;
use App\Services\Training\ClashFinder;
use App\Support\TableSearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** L&D's workbench for live sessions (sessions.manage); the trainer assigned to a session may also run its attendance. */
class SessionAdminController extends Controller
{
    public const FOCUS = ['Competence', 'Culture', 'Leadership', 'Diversity & Inclusion'];

    /* ------------------------------------------------------------ details */

    public function create()
    {
        return view('themes.summit.sessions.form', ['session' => new TrainingSession(['status' => 'published']), 'days' => collect(), 'trainers' => $this->trainers(), 'focuses' => self::FOCUS, 'titles' => $this->existingTitles()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $session = TrainingSession::create($this->sessionData($request) + ['status' => 'published']);
        $this->saveDays($session, $request);
        $clash = $this->clashLines($session);

        return redirect()->route('sessions.participants', $session->id)->with('success', __('ui.sessions.saved'))->with('warning', $clash);
    }

    public function edit(int $id)
    {
        $session = TrainingSession::findOrFail($id);

        return view('themes.summit.sessions.form', ['session' => $session, 'days' => $session->days()->get(), 'trainers' => $this->trainers(), 'focuses' => self::FOCUS, 'titles' => $this->existingTitles(), 'clashes' => $this->clashLines($session, true)]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $session = TrainingSession::findOrFail($id);
        $data = $this->sessionData($request, $session);
        if ($blocked = $this->removedDayWithAttendance($session, $request)) {
            return back()->withErrors(['days' => __('ui.sform.err_day_attended', ['date' => $blocked])])->withInput();
        }
        $session->update($data + ['status' => $request->validate(['status' => ['required', Rule::in(['draft', 'published', 'cancelled'])]])['status']]);
        $this->saveDays($session, $request);

        return redirect()->route('sessions.edit', $session->id)->with('success', __('ui.sessions.saved'));
    }

    public function destroy(int $id): RedirectResponse
    {
        TrainingSession::findOrFail($id)->delete();

        return redirect()->route('sessions.index')->with('success', __('ui.sessions.deleted'));
    }

    /** @return array<string, mixed> */
    private function sessionData(Request $request, ?TrainingSession $editing = null): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255', Rule::unique('training_sessions', 'title')->where(fn ($q) => $q->where('batch_no', $request->input('batch_no')))->ignore($editing?->id)],
            'batch_no' => ['required', 'string', 'max:100'],
            'mode' => ['required', Rule::in(['offline', 'online', 'hybrid'])], 'location' => ['nullable', 'string', 'max:255'],
            'focus' => ['required', 'string', 'max:100'], 'mandatory' => ['sometimes', 'boolean'], 'description' => ['nullable', 'string', 'max:5000'], 'outline' => ['nullable', 'string', 'max:5000'], 'summary' => ['nullable', 'string', 'max:5000'],
            'trainer_id' => ['required', Rule::exists('training_trainers', 'id')],
            'survey_start' => ['required', 'date'], 'survey_expiry' => ['required', 'date', 'after_or_equal:survey_start'],
            'manager_survey_start' => ['required', 'date'], 'manager_survey_expiry' => ['required', 'date', 'after_or_equal:manager_survey_start'],
            'days' => ['required', 'array', 'min:1', 'max:60'], 'days.*.date' => ['required', 'date', 'distinct'], 'days.*.starts_at' => ['required', 'date_format:H:i'], 'days.*.ends_at' => ['required', 'date_format:H:i'],
        ], [
            'title.unique' => __('ui.sform.err_duplicate'),
            'days.required' => __('ui.sform.err_days'), 'days.min' => __('ui.sform.err_days'),
        ]);
        unset($data['days']);
        $data['mandatory'] = $request->boolean('mandatory');
        $data['trainer_name'] = ! empty($data['trainer_id']) ? TrainingTrainer::whereKey($data['trainer_id'])->value('name') : null;

        // the session's overall window follows its days
        $dates = collect($request->input('days', []))->filter(fn ($d) => ! empty($d['date']))->sortBy('date')->values();
        if ($dates->isNotEmpty()) {
            $first = $dates->first();
            $last = $dates->last();
            $data['starts_at'] = $first['date'].' '.($first['starts_at'] ?? '00:00');
            $data['ends_at'] = $last['date'].' '.($last['ends_at'] ?? '23:59');
        }

        return $data;
    }

    /** The first date among the days that would be removed and already has attendance recorded, so it can be refused (null when none). */
    private function removedDayWithAttendance(TrainingSession $session, Request $request): ?string
    {
        $kept = collect($request->input('days', []))->pluck('date')->filter()->all();
        foreach ($session->days()->get() as $day) {
            if (! in_array($day->date->toDateString(), $kept, true) && TrainingAttendance::where('session_day_id', $day->id)->exists()) {
                return $day->date->toDateString();
            }
        }

        return null;
    }

    /** Replace the day rows with the submitted ones, keeping the attendance of days that stay (matched by date). */
    private function saveDays(TrainingSession $session, Request $request): void
    {
        $rows = collect($request->input('days', []))->filter(fn ($d) => ! empty($d['date']))->unique('date')->values();
        $existing = $session->days()->get()->keyBy(fn ($d) => $d->date->toDateString());

        foreach ($rows as $row) {
            $day = $existing->pull($row['date']);
            $values = ['starts_at' => $row['starts_at'] ?: null, 'ends_at' => $row['ends_at'] ?: null];
            $day ? $day->update($values) : TrainingSessionDay::create(['session_id' => $session->id, 'date' => $row['date']] + $values);
        }
        foreach ($existing as $removed) {
            TrainingAttendance::where('session_day_id', $removed->id)->delete();
            $removed->delete();
        }
        $session->participants()->pluck('user_id')->each(fn ($userId) => $session->syncRecord((int) $userId));
    }

    /** Warning text for trainer / place clashes, or null when there are none. */
    private function clashLines(TrainingSession $session, bool $asList = false): array|string|null
    {
        $lines = app(ClashFinder::class)->lines(app(ClashFinder::class)->find($session));
        if ($lines->isEmpty()) {
            return $asList ? [] : null;
        }

        return $asList ? $lines->all() : __('ui.sessions.clash_intro').' '.$lines->implode(' ');
    }

    /* ----------------------------------------------------------- bulk */

    /** Publish, unpublish, cancel or duplicate several sessions at once. */
    public function bulk(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:200'], 'ids.*' => ['integer'],
            'action' => ['required', Rule::in(['publish', 'draft', 'cancel', 'duplicate'])],
            'shift' => ['nullable', 'integer', 'min:0', 'max:730'],
        ], ['ids.required' => __('ui.sessions.bulk_none')]);

        $sessions = TrainingSession::whereIn('id', $data['ids'])->get();
        foreach ($sessions as $session) {
            match ($data['action']) {
                'publish' => $session->update(['status' => 'published']),
                'draft' => $session->update(['status' => 'draft']),
                'cancel' => $session->update(['status' => 'cancelled']),
                'duplicate' => $this->duplicate($session, (int) ($data['shift'] ?? 0)),
                default => throw new \InvalidArgumentException('Unknown bulk action'),
            };
        }

        return redirect()->route('sessions.index', array_filter(['mine' => $request->input('mine')]))->with('success', trans_choice('ui.sessions.bulk_done_n', $sessions->count(), ['count' => $sessions->count()]));
    }

    /** A draft copy of a session: same details and days (moved later by $shiftDays), without participants, attendance or PIN. */
    private function duplicate(TrainingSession $session, int $shiftDays): TrainingSession
    {
        $shift = fn ($value) => $value ? $value->copy()->addDays($shiftDays) : null;
        $copy = TrainingSession::create([
            'title' => $session->title.' '.__('ui.sessions.copy_suffix'), 'batch_no' => $session->batch_no, 'mode' => $session->mode, 'location' => $session->location,
            'focus' => $session->focus, 'mandatory' => $session->mandatory, 'description' => $session->description, 'outline' => $session->outline, 'summary' => $session->summary,
            'trainer_id' => $session->trainer_id, 'trainer_name' => $session->trainer_name, 'status' => 'draft',
            'starts_at' => $shift($session->starts_at), 'ends_at' => $shift($session->ends_at),
            'survey_start' => $shift($session->survey_start), 'survey_expiry' => $shift($session->survey_expiry),
            'manager_survey_start' => $shift($session->manager_survey_start), 'manager_survey_expiry' => $shift($session->manager_survey_expiry),
        ]);
        foreach ($session->days()->get() as $day) {
            TrainingSessionDay::create(['session_id' => $copy->id, 'date' => $day->date->copy()->addDays($shiftDays)->toDateString(), 'starts_at' => $day->starts_at, 'ends_at' => $day->ends_at]);
        }

        return $copy;
    }

    /** Titles already used, offered as suggestions so a new batch of the same training is spelled the same way. */
    private function existingTitles()
    {
        return TrainingSession::query()->distinct()->orderBy('title')->pluck('title');
    }

    private function trainers()
    {
        return TrainingTrainer::where('active', true)->orderBy('name')->get(['id', 'name', 'type', 'institute']);
    }

    /* ------------------------------------------------------- participants */

    public function participants(Request $request, int $id)
    {
        $session = TrainingSession::findOrFail($id);
        $roster = TableSearch::collection(TrainingParticipant::with('user')->where('session_id', $session->id)->get()->sortBy(fn (TrainingParticipant $p) => $p->user->name), $request, fn (TrainingParticipant $p) => $p->user->name.' '.$p->user->email.' '.$p->user->emp_id.' '.$p->company);

        return view('themes.summit.sessions.participants', ['session' => $session, 'roster' => $roster, 'preview' => session('training.import.'.$session->id)]);
    }

    /** Step one: read e-mails from the box or an uploaded CSV and show who matches. Nothing is added yet. */
    public function previewParticipants(Request $request, int $id): RedirectResponse
    {
        $session = TrainingSession::findOrFail($id);
        $request->validate(['emails' => ['nullable', 'string', 'max:100000'], 'file' => ['nullable', 'file', 'mimes:csv,txt', 'max:2048']]);

        $text = (string) $request->input('emails', '');
        if ($request->hasFile('file')) {
            $text .= "\n".file_get_contents($request->file('file')->getRealPath());
        }
        $emails = collect(preg_split('/[\s,;]+/', mb_strtolower($text)) ?: [])
            ->map(fn ($e) => trim($e, " \t\n\r\0\x0B\"'"))->filter(fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL))->unique()->values();
        if ($emails->isEmpty()) {
            return back()->withErrors(['emails' => __('ui.sessions.no_emails')]);
        }

        $users = User::whereIn('email', $emails)->get()->keyBy(fn (User $u) => mb_strtolower($u->email));
        $already = TrainingParticipant::where('session_id', $session->id)->pluck('user_id')->flip();
        $preview = ['new' => [], 'already' => [], 'unknown' => []];
        foreach ($emails as $email) {
            $user = $users->get($email);
            if (! $user) {
                $preview['unknown'][] = $email;
            } elseif ($already->has($user->id)) {
                $preview['already'][] = $email;
            } else {
                $preview['new'][] = $user->id;
            }
        }

        return redirect()->route('sessions.participants', $session->id)->with('training.import.'.$session->id, $preview);
    }

    /** Step two: add the people that matched. */
    public function addParticipants(Request $request, int $id): RedirectResponse
    {
        $session = TrainingSession::findOrFail($id);
        $ids = collect($request->input('user_ids', []))->map(fn ($v) => (int) $v)->filter()->unique();
        $added = 0;

        foreach (User::whereIn('id', $ids)->get() as $user) {
            $participant = TrainingParticipant::firstOrCreate(['session_id' => $session->id, 'user_id' => $user->id], ['company' => $user->company_name, 'source' => 'manual']);
            if ($participant->wasRecentlyCreated) {
                $session->syncRecord($user->id);
                $user->notify(new LearningNotice('session_added', $session->title, route('sessions.show', $session->id), $session->starts_at?->toDateString()));
                $added++;
            }
        }

        return redirect()->route('sessions.participants', $session->id)->with('success', trans_choice('ui.sessions.added_n', $added, ['count' => $added]));
    }

    public function removeParticipant(int $id, int $userId): RedirectResponse
    {
        $session = TrainingSession::findOrFail($id);
        DB::transaction(function () use ($session, $userId) {
            TrainingParticipant::where('session_id', $session->id)->where('user_id', $userId)->delete();
            TrainingAttendance::whereIn('session_day_id', $session->days()->pluck('id'))->where('user_id', $userId)->delete();
            $session->item()?->records()->where('user_id', $userId)->delete();
        });

        return back()->with('success', __('ui.sessions.removed'));
    }

    /* --------------------------------------------------------- attendance */

    private function authorizeAttendance(TrainingSession $session): void
    {
        $user = Auth::user();
        abort_unless($user->can('sessions.manage') || $session->isTrainedBy($user), 404);
    }

    public function attendance(Request $request, int $id)
    {
        $session = TrainingSession::with('days')->findOrFail($id);
        $this->authorizeAttendance($session);
        $roster = TableSearch::collection(TrainingParticipant::with('user')->where('session_id', $session->id)->get()->sortBy(fn (TrainingParticipant $p) => $p->user->name), $request, fn (TrainingParticipant $p) => $p->user->name.' '.$p->user->email.' '.$p->user->emp_id);
        $present = TrainingAttendance::whereIn('session_day_id', $session->days->pluck('id'))->get()->mapWithKeys(fn ($a) => [$a->session_day_id.'-'.$a->user_id => $a->method]);

        return view('themes.summit.sessions.attendance', ['session' => $session, 'roster' => $roster, 'present' => $present, 'pinLive' => app(AttendanceService::class)->pinIsLive($session)]);
    }

    public function toggleAttendance(Request $request, int $id, AttendanceService $service): RedirectResponse
    {
        $session = TrainingSession::findOrFail($id);
        $this->authorizeAttendance($session);
        $data = $request->validate(['day' => ['required', 'integer'], 'user' => ['required', 'integer'], 'present' => ['required', 'boolean']]);
        $day = $session->days()->findOrFail($data['day']);
        abort_unless(TrainingParticipant::where('session_id', $session->id)->where('user_id', $data['user'])->exists(), 404);

        $data['present'] ? $service->mark($session, $day, (int) $data['user'], 'manual', Auth::id()) : $service->unmark($session, $day, (int) $data['user']);

        return back();
    }

    /** Mark everybody present (or nobody) for one day. */
    public function markDay(Request $request, int $id, int $dayId, AttendanceService $service): RedirectResponse
    {
        $session = TrainingSession::findOrFail($id);
        $this->authorizeAttendance($session);
        $day = $session->days()->findOrFail($dayId);
        $present = $request->boolean('present', true);

        foreach (TrainingParticipant::where('session_id', $session->id)->pluck('user_id') as $userId) {
            $present ? $service->mark($session, $day, (int) $userId, 'manual', Auth::id()) : $service->unmark($session, $day, (int) $userId);
        }

        return back()->with('success', __('ui.sessions.saved'));
    }

    public function pin(Request $request, int $id, AttendanceService $service): RedirectResponse
    {
        $session = TrainingSession::findOrFail($id);
        $this->authorizeAttendance($session);

        if ($request->input('action') === 'clear') {
            $service->clearPin($session);

            return back()->with('success', __('ui.sessions.pin_cleared'));
        }
        $minutes = (int) $request->validate(['minutes' => ['required', 'integer', 'min:1', 'max:720']])['minutes'];
        $service->generatePin($session, $minutes);

        return back()->with('success', __('ui.sessions.pin_generated'));
    }

    public function exportAttendance(int $id): StreamedResponse
    {
        $session = TrainingSession::with('days')->findOrFail($id);
        $this->authorizeAttendance($session);
        $roster = TrainingParticipant::with('user')->where('session_id', $session->id)->get()->sortBy(fn (TrainingParticipant $p) => $p->user->name)->values();
        $present = TrainingAttendance::whereIn('session_day_id', $session->days->pluck('id'))->get()->mapWithKeys(fn ($a) => [$a->session_day_id.'-'.$a->user_id => true]);

        return response()->streamDownload(function () use ($session, $roster, $present) {
            $out = fopen('php://output', 'w');
            fputcsv($out, array_merge(['Name', 'E-mail', 'Company'], $session->days->map(fn ($d) => $d->date->toDateString())->all(), ['Days attended']));
            foreach ($roster as $p) {
                $marks = $session->days->map(fn ($d) => $present->has($d->id.'-'.$p->user_id) ? 'Present' : 'Absent');
                // a leading = + - @ would be run as a formula by a spreadsheet; keep names and e-mails as text
                fputcsv($out, array_merge([self::csvSafe($p->user->name), self::csvSafe($p->user->email), strtoupper((string) $p->company)], $marks->all(), [$marks->filter(fn ($m) => $m === 'Present')->count().'/'.$marks->count()]));
            }
            fclose($out);
        }, 'attendance-'.$session->id.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private static function csvSafe(?string $value): string
    {
        $value = (string) $value;

        return $value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'".$value : $value;
    }

    /* ------------------------------------------------------------ trainers */

    public function trainerIndex(Request $request)
    {
        return view('themes.summit.sessions.trainers', ['trainers' => TableSearch::paginate(TrainingTrainer::orderByDesc('active')->orderBy('name'), $request, ['name', 'email', 'institute', 'type'])]);
    }

    public function trainerEdit(int $id)
    {
        return view('themes.summit.sessions.trainer-edit', ['trainer' => TrainingTrainer::findOrFail($id)]);
    }

    public function trainerUpdate(Request $request, int $id): RedirectResponse
    {
        $trainer = TrainingTrainer::findOrFail($id);
        $data = $request->validate(['name' => ['required', 'string', 'max:255'], 'designation' => ['nullable', 'string', 'max:255'], 'institute' => ['nullable', 'string', 'max:255'], 'bio' => ['nullable', 'string', 'max:1000'], 'email' => ['nullable', 'email', 'max:255']]);
        $trainer->update($data);

        return redirect()->route('sessions.trainers')->with('success', __('ui.sessions.saved'));
    }

    public function trainerStore(Request $request): RedirectResponse|JsonResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:255'], 'email' => ['nullable', 'required_if:type,internal', 'email', 'max:255'], 'institute' => ['nullable', 'string', 'max:255'], 'designation' => ['nullable', 'string', 'max:255'], 'bio' => ['nullable', 'string', 'max:1000'], 'type' => ['required', Rule::in(['internal', 'external'])], 'status' => ['nullable', Rule::in(['0', '1'])]]);
        $active = ! $request->has('status') || $request->boolean('status');
        $email = mb_strtolower((string) ($data['email'] ?? ''));
        $trainer = TrainingTrainer::create(collect($data)->except('status')->all() + ['active' => $active, 'user_id' => $email ? User::where('email', $email)->value('id') : null]);

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'trainer' => ['id' => $trainer->id, 'name' => $trainer->name, 'institute' => $trainer->institute, 'designation' => $trainer->designation, 'type' => $trainer->type]]);
        }

        return back()->with('success', __('ui.sessions.saved'));
    }

    public function trainerToggle(int $id): RedirectResponse
    {
        $trainer = TrainingTrainer::findOrFail($id);
        $trainer->update(['active' => ! $trainer->active]);

        return back();
    }
}
