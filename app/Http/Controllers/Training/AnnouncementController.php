<?php

namespace App\Http\Controllers\Training;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Training\SessionAnnouncement;
use App\Models\Training\SessionAnnouncementFile;
use App\Models\Training\SessionInterest;
use App\Models\Training\TrainingSession;
use App\Models\Training\TrainingTrainer;
use App\Models\User;
use App\Services\Training\AnnouncementException;
use App\Services\Training\AnnouncementLetter;
use App\Services\Training\AnnouncementService;
use App\Support\TableSearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** L&D: announce a session, review who is interested and decide (sessions.manage). */
class AnnouncementController extends Controller
{
    public function __construct(private readonly AnnouncementService $service) {}

    public function index(Request $request)
    {
        $announcements = TableSearch::paginate(SessionAnnouncement::with('session')->withCount([
            'interests as interested_count' => fn ($q) => $q->where('status', 'interested'),
            'interests as approved_count' => fn ($q) => $q->where('status', 'approved'),
            'interests as waiting_count' => fn ($q) => $q->where('status', 'waitlisted'),
        ])->latest('id'), $request, ['session.title']);

        return view('themes.summit.sessions.announcements', ['announcements' => $announcements]);
    }

    /* ------------------------------------------------------------ announce */

    public function edit(Request $request, int $id)
    {
        $session = TrainingSession::with('speakers')->findOrFail($id);
        $announcement = SessionAnnouncement::with(['audiences', 'files'])->where('session_id', $session->id)->first() ?? new SessionAnnouncement(['audience_mode' => 'everyone', 'status' => 'draft', 'closes_at' => now()->addDays(7)->setTime(17, 0)]);
        $chosen = $announcement->audiences->groupBy('target_type')->map(fn ($rows) => $rows->pluck('target_id')->all());

        // the letter starts from an earlier one (?copy=) or, for a first announcement, from the session's own text
        $copyFrom = $request->filled('copy') ? SessionAnnouncement::find($request->integer('copy')) : null;
        if ($copyFrom && $copyFrom->session_id !== $session->id && (! $announcement->exists || $announcement->status === 'draft')) {
            foreach (['greeting', 'intro', 'key_areas', 'notes', 'nomination_url', 'nomination_label', 'closing', 'signature', 'contact_name', 'contact_email', 'contact_phone', 'venue_note', 'lang_bn'] as $field) {
                $announcement->{$field} = $copyFrom->{$field};
            }
        } elseif (! $announcement->exists) {
            $announcement->intro = $session->description;
            $announcement->key_areas = AnnouncementLetter::lines($session->outline) ?: null;
            $announcement->notes = AnnouncementLetter::lines($session->summary) ?: null;
        }

        return view('themes.summit.sessions.announce', [
            'trainers' => TrainingTrainer::where('active', true)->orderBy('name')->get(['id', 'name', 'institute', 'designation']),
            'speakerIds' => $session->speakers->pluck('id')->map(fn ($v) => (string) $v)->all(),
            'earlier' => SessionAnnouncement::with('session:id,title,batch_no')->where('session_id', '!=', $session->id)->latest('id')->limit(30)->get(),
            'session' => $session, 'announcement' => $announcement, 'chosen' => $chosen,
            'companies' => Company::orderBy('name')->get(['slug', 'name']), 'departments' => Department::orderBy('name')->get(['id', 'name']), 'designations' => Designation::orderBy('name')->get(['id', 'name']),
            'people' => User::whereIn('id', $chosen->get('user', []))->orderBy('name')->get(['id', 'name', 'email']),
            'reach' => $announcement->exists ? $announcement->audienceQuery()->count() : User::where('active_status', User::STATUS_ACTIVE)->count(),
        ]);
    }

    /** How many people the chosen audience reaches (the live counter on the form). */
    public function reach(Request $request): JsonResponse
    {
        if ($request->input('audience_mode') !== 'selected') {
            return response()->json(['count' => User::where('active_status', User::STATUS_ACTIVE)->count()]);
        }
        $typed = collect(preg_split('/[\s,;]+/', (string) $request->input('people', ''), -1, PREG_SPLIT_NO_EMPTY))->map(fn ($v) => mb_strtolower(trim($v)))->unique();
        $users = User::where('active_status', User::STATUS_ACTIVE)->where(function ($w) use ($request, $typed) {
            $w->whereRaw('1 = 0');
            if ($typed->isNotEmpty()) {
                $w->orWhereIn(DB::raw('lower(email)'), $typed)->orWhereIn(DB::raw('lower(emp_id)'), $typed);
            }
            $w->orWhereIn('company_name', (array) $request->input('company', []))->orWhereIn('department_id', (array) $request->input('department', []))
                ->orWhereIn('designation_id', (array) $request->input('designation', []))->orWhereIn('id', (array) $request->input('user', []));
        });

        return response()->json(['count' => $users->count()]);
    }

    public function save(Request $request, int $id): RedirectResponse
    {
        $session = TrainingSession::findOrFail($id);
        abort_if($session->status === 'cancelled', 404);
        $publish = $request->input('action') === 'publish';
        $existing = SessionAnnouncement::where('session_id', $session->id)->first();

        $data = $request->validate([
            'audience_mode' => ['required', 'in:everyone,selected'],
            'company' => ['array'], 'company.*' => ['string', 'max:50'], 'department' => ['array'], 'department.*' => ['integer'], 'designation' => ['array'], 'designation.*' => ['integer'],
            'people' => ['nullable', 'string', 'max:5000'],
            'opens_at' => ['nullable', 'date'], 'closes_at' => ['required', 'date', $request->filled('opens_at') ? 'after:opens_at' : 'date', $publish ? 'after:now' : 'date', $publish && $session->starts_at ? 'before_or_equal:'.$session->starts_at->toDateTimeString() : 'date'],
            'seats' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'greeting' => ['nullable', 'string', 'max:120'], 'intro' => ['nullable', 'string', 'max:5000'], 'closing' => ['nullable', 'string', 'max:2000'], 'signature' => ['nullable', 'string', 'max:255'],
            'key_areas' => ['nullable', 'array', 'max:20'], 'key_areas.*' => ['nullable', 'string', 'max:300'], 'notes' => ['nullable', 'array', 'max:20'], 'notes.*' => ['nullable', 'string', 'max:300'],
            'nomination_url' => ['nullable', 'url:http,https', 'max:500'], 'nomination_label' => ['nullable', 'string', 'max:80'],
            'contact_name' => ['nullable', 'string', 'max:150'], 'contact_email' => ['nullable', 'email', 'max:191'], 'contact_phone' => ['nullable', 'string', 'max:50'], 'venue_note' => ['nullable', 'string', 'max:255'],
            'cover_file_id' => ['nullable', 'integer'], 'speakers' => ['nullable', 'array', 'max:10'], 'speakers.*' => ['integer', Rule::exists('training_trainers', 'id')],
            'bn' => ['nullable', 'array'], 'bn.greeting' => ['nullable', 'string', 'max:120'], 'bn.intro' => ['nullable', 'string', 'max:5000'], 'bn.closing' => ['nullable', 'string', 'max:2000'], 'bn.signature' => ['nullable', 'string', 'max:255'],
            'bn.key_areas' => ['nullable', 'array', 'max:20'], 'bn.key_areas.*' => ['nullable', 'string', 'max:300'], 'bn.notes' => ['nullable', 'array', 'max:20'], 'bn.notes.*' => ['nullable', 'string', 'max:300'],
            'files' => ['array', 'max:5'], 'files.*' => ['file', 'max:10240', 'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,png,jpg,jpeg,zip,txt'],
            'remove_files' => ['array'], 'remove_files.*' => ['integer'],
        ], ['closes_at.before_or_equal' => __('ui.ann.err_cutoff_late')]);

        // chosen people are typed as e-mails or employee ids
        $people = collect(preg_split('/[\s,;]+/', (string) ($data['people'] ?? ''), -1, PREG_SPLIT_NO_EMPTY))->map(fn ($v) => mb_strtolower(trim($v)))->unique();
        $found = $people->isEmpty() ? collect() : User::where(fn ($q) => $q->whereIn(DB::raw('lower(email)'), $people)->orWhereIn(DB::raw('lower(emp_id)'), $people))->get(['id', 'email', 'emp_id']);
        $unknown = $people->reject(fn ($p) => $found->contains(fn ($u) => mb_strtolower((string) $u->email) === $p || mb_strtolower((string) $u->emp_id) === $p));

        $targets = collect();
        foreach ((array) ($data['company'] ?? []) as $v) {
            $targets->push(['target_type' => 'company', 'target_id' => (string) $v]);
        }
        foreach ((array) ($data['department'] ?? []) as $v) {
            $targets->push(['target_type' => 'department', 'target_id' => (string) $v]);
        }
        foreach ((array) ($data['designation'] ?? []) as $v) {
            $targets->push(['target_type' => 'designation', 'target_id' => (string) $v]);
        }
        foreach ($found as $u) {
            $targets->push(['target_type' => 'user', 'target_id' => (string) $u->id]);
        }
        if ($data['audience_mode'] === 'selected' && $targets->isEmpty()) {
            return back()->withErrors(['audience_mode' => __('ui.ann.err_no_audience')])->withInput();
        }
        if ($publish && $data['audience_mode'] === 'selected' && $unknown->isNotEmpty()) {
            return back()->withErrors(['people' => __('ui.ann.err_unknown_people', ['list' => $unknown->take(5)->implode(', ')])])->withInput();
        }

        $announcement = SessionAnnouncement::updateOrCreate(['session_id' => $session->id], [
            'audience_mode' => $data['audience_mode'], 'opens_at' => $data['opens_at'] ?? null, 'closes_at' => $data['closes_at'], 'seats' => $data['seats'] ?? null,
            'created_by' => data_get($existing, 'created_by') ?? Auth::id(),
            'greeting' => $this->clean($data['greeting'] ?? null), 'intro' => $this->clean($data['intro'] ?? null), 'closing' => $this->clean($data['closing'] ?? null), 'signature' => $this->clean($data['signature'] ?? null),
            'key_areas' => $this->items($data['key_areas'] ?? []), 'notes' => $this->items($data['notes'] ?? []),
            'nomination_url' => $data['nomination_url'] ?? null, 'nomination_label' => $this->clean($data['nomination_label'] ?? null),
            'contact_name' => $this->clean($data['contact_name'] ?? null), 'contact_email' => $data['contact_email'] ?? null, 'contact_phone' => $this->clean($data['contact_phone'] ?? null), 'venue_note' => $this->clean($data['venue_note'] ?? null),
            'lang_bn' => array_filter([
                'greeting' => $this->clean($data['bn']['greeting'] ?? null), 'intro' => $this->clean($data['bn']['intro'] ?? null), 'closing' => $this->clean($data['bn']['closing'] ?? null), 'signature' => $this->clean($data['bn']['signature'] ?? null),
                'key_areas' => $this->items($data['bn']['key_areas'] ?? []), 'notes' => $this->items($data['bn']['notes'] ?? []),
            ]) ?: null,
            'status' => $existing && $existing->status !== 'cancelled' ? $existing->status : 'draft',
        ]);
        $announcement->audiences()->delete();
        if ($data['audience_mode'] === 'selected') {
            $announcement->audiences()->createMany($targets->all());
        }

        $announcement->files()->whereIn('id', $data['remove_files'] ?? [])->get()->each(function (SessionAnnouncementFile $file) {
            Storage::disk('local')->delete($file->path);
            $file->delete();
        });
        foreach ($request->file('files', []) as $upload) {
            $path = $upload->storeAs('announcements/'.$announcement->id, bin2hex(random_bytes(8)).'.'.$upload->getClientOriginalExtension(), 'local');
            $announcement->files()->create(['name' => mb_substr($upload->getClientOriginalName(), 0, 200), 'path' => $path, 'size' => $upload->getSize(), 'mime' => $upload->getMimeType()]);
        }

        // the cover must be one of this announcement's pictures
        $cover = $announcement->files()->where('mime', 'like', 'image/%')->find($data['cover_file_id'] ?? 0);
        $announcement->update(['cover_file_id' => $cover?->id]);

        // the speakers of the letter, in the order L&D listed them
        DB::table('session_speakers')->where('session_id', $session->id)->delete();
        foreach (array_values(array_unique($data['speakers'] ?? [])) as $position => $trainerId) {
            DB::table('session_speakers')->insert(['session_id' => $session->id, 'trainer_id' => $trainerId, 'position' => $position]);
        }

        if ($request->input('action') === 'preview') {
            return redirect()->route('sessions.announcement.show', $session->id)->with('success', __('ui.ann.preview_saved'));
        }

        if ($publish) {
            $told = $this->service->publish($announcement);

            return redirect()->route('sessions.interests', $session->id)->with('success', trans_choice('ui.ann.published_n', $told, ['count' => $told]));
        }

        return redirect()->route('sessions.announce', $session->id)->with('success', __('ui.ann.saved_draft'))
            ->with('warning', $unknown->isNotEmpty() ? __('ui.ann.err_unknown_people', ['list' => $unknown->take(5)->implode(', ')]) : null);
    }

    private function clean(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    /** A list from the form without the empty rows. @param  array<int, mixed>  $items @return list<string>|null */
    private function items(array $items): ?array
    {
        $clean = array_values(array_filter(array_map(fn ($v) => trim((string) $v), $items), fn ($v) => $v !== ''));

        return $clean ?: null;
    }

    public function cancel(int $id): RedirectResponse
    {
        SessionAnnouncement::where('session_id', $id)->firstOrFail()->update(['status' => 'cancelled']);

        return redirect()->route('sessions.announcements')->with('success', __('ui.ann.cancelled'));
    }

    /* ------------------------------------------------------------ interest */

    public function interests(Request $request, int $id)
    {
        $session = TrainingSession::findOrFail($id);
        $announcement = SessionAnnouncement::where('session_id', $session->id)->first();
        if (! $announcement) {
            return redirect()->route('sessions.announce', $session->id)->with('info', __('ui.ann.no_interest_yet'));
        }
        $status = in_array($request->query('status'), SessionInterest::STATUSES, true) ? (string) $request->query('status') : null;
        $interests = TableSearch::paginate(
            $announcement->interests()->with('user')->when($status, fn ($q) => $q->where('status', $status))->orderBy('created_at')->orderBy('id'),
            $request, ['user.name', 'user.email', 'user.emp_id', 'note'], 25,
        );
        $counts = $announcement->interests()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');

        return view('themes.summit.sessions.interests', [
            'session' => $session, 'announcement' => $announcement, 'interests' => $interests, 'counts' => $counts, 'status' => $status,
            'pool' => $this->service->pool($announcement), 'departments' => Department::pluck('name', 'id'),
        ]);
    }

    public function decide(Request $request, int $id): RedirectResponse
    {
        $announcement = SessionAnnouncement::where('session_id', $id)->firstOrFail();
        $data = $request->validate(['ids' => ['required', 'array', 'min:1', 'max:500'], 'ids.*' => ['integer'], 'action' => ['required', 'in:approve,waitlist,decline'], 'note' => ['nullable', 'string', 'max:500']], ['ids.required' => __('ui.ann.err_none_selected')]);
        $done = 0;
        $blocked = 0;

        foreach ($announcement->interests()->with(['user', 'session', 'announcement'])->whereIn('id', $data['ids'])->orderBy('created_at')->get() as $interest) {
            try {
                match ($data['action']) {
                    'approve' => $this->service->approve($interest, Auth::user(), $data['note'] ?? null),
                    'waitlist' => $this->service->mark($interest, 'waitlisted', Auth::user(), $data['note'] ?? null),
                    'decline' => $this->service->mark($interest, 'declined', Auth::user(), $data['note'] ?? null),
                    default => null,
                };
                $done++;
            } catch (AnnouncementException) {
                $blocked++;
            }
        }

        return back()->with($blocked ? 'warning' : 'success', trans_choice('ui.ann.decided_n', $done, ['count' => $done]).($blocked ? ' '.trans_choice('ui.ann.blocked_n', $blocked, ['count' => $blocked]) : ''));
    }

    public function add(Request $request, int $id): RedirectResponse
    {
        $announcement = SessionAnnouncement::where('session_id', $id)->firstOrFail();
        $data = $request->validate(['people' => ['required', 'string', 'max:5000'], 'status' => ['required', 'in:waitlisted,approved']]);
        $tokens = collect(preg_split('/[\s,;]+/', $data['people'], -1, PREG_SPLIT_NO_EMPTY))->map(fn ($v) => mb_strtolower(trim($v)))->unique();
        $users = User::where('active_status', User::STATUS_ACTIVE)->where(fn ($q) => $q->whereIn(DB::raw('lower(email)'), $tokens)->orWhereIn(DB::raw('lower(emp_id)'), $tokens))->get();
        $unknown = $tokens->reject(fn ($t) => $users->contains(fn ($u) => mb_strtolower((string) $u->email) === $t || mb_strtolower((string) $u->emp_id) === $t));
        $added = $this->service->addPeople($announcement, $users, $data['status'], Auth::user());

        return back()->with($unknown->isNotEmpty() ? 'warning' : 'success', trans_choice('ui.ann.added_n', $added, ['count' => $added]).($unknown->isNotEmpty() ? ' '.__('ui.ann.err_unknown_people', ['list' => $unknown->take(5)->implode(', ')]) : ''));
    }

    /** Bring people who waited for an earlier batch of the same training into this one. */
    public function fromPool(Request $request, int $id): RedirectResponse
    {
        $announcement = SessionAnnouncement::with('session')->where('session_id', $id)->firstOrFail();
        $data = $request->validate(['ids' => ['required', 'array', 'min:1', 'max:500'], 'ids.*' => ['integer'], 'status' => ['required', 'in:waitlisted,approved']], ['ids.required' => __('ui.ann.err_none_selected')]);
        $allowed = $this->service->pool($announcement)->whereIn('id', $data['ids']);
        $added = $this->service->addPeople($announcement, $allowed->map(fn ($i) => $i->user), $data['status'], Auth::user(), 'pool');

        return back()->with('success', trans_choice('ui.ann.added_n', $added, ['count' => $added]));
    }

    public function export(int $id): StreamedResponse
    {
        $announcement = SessionAnnouncement::with('session')->where('session_id', $id)->firstOrFail();

        return response()->streamDownload(function () use ($announcement) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Name', 'Email', 'Employee ID', 'Company', 'Status', 'Interest time', 'Note', 'L&D note']);
            foreach ($announcement->interests()->with('user')->orderBy('created_at')->cursor() as $i) {
                $cells = [$i->user->name, $i->user->email, $i->user->emp_id, $i->user->company_name, $i->status, $i->created_at?->format('Y-m-d H:i'), $i->note, $i->lnd_note];
                fputcsv($out, array_map(fn ($v) => is_string($v) && $v !== '' && in_array($v[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'".$v : $v, $cells));
            }
            fclose($out);
        }, 'interest-'.$announcement->session_id.'-'.now()->format('Ymd').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
