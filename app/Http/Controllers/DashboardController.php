<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Learning\PathController;
use App\Models\Certificate;
use App\Models\Complete;
use App\Models\Course;
use App\Models\Enroll;
use App\Models\LearningItem;
use App\Models\Review;
use App\Models\Training\TrainingAttendance;
use App\Models\Training\TrainingSession;
use App\Models\Training\TrainingSessionDay;
use App\Models\Training\TrainingSurveySubmission;
use App\Models\Training\TrainingTrainer;
use App\Services\LearnerFeed;
use App\Services\LearnerOverview;
use App\Services\Training\SurveyService;
use App\Support\TableSearch;
use Carbon\CarbonPeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        $enrolledCount = Enroll::whereUserId($user->id)->whereStatus('success')->count();
        $completedCount = Complete::whereUserId($user->id)->whereNotNull('completed_course_id')->count();
        $myReviewsCount = Review::whereUserId($user->id)->count();

        return view(theme('dashboard.dashboard'), [
            'title' => __t('dashboard'),
            'enrolledCount' => $enrolledCount,
            'completedCount' => $completedCount,
            'myReviewsCount' => $myReviewsCount,
            'chartData' => $user->isInstructor() ? $this->monthlyEnrolments($user->id) : null,
        ]);
    }

    /** New enrolments per day this month in the courses the user teaches. */
    private function monthlyEnrolments(int $instructorId): array
    {
        $start = now()->startOfMonth();
        $end = now()->endOfMonth();

        $perDay = DB::table('enrolls')
            ->join('course_user', 'course_user.course_id', '=', 'enrolls.course_id')
            ->where('course_user.user_id', $instructorId)
            ->where('enrolls.status', 'success')
            ->whereBetween('enrolls.enrolled_at', [$start, $end])
            ->selectRaw('DATE(enrolls.enrolled_at) as day, COUNT(*) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        $chart = [];
        foreach (CarbonPeriod::create($start, $end) as $day) {
            $chart[$day->format('d')] = (int) ($perDay[$day->format('Y-m-d')] ?? 0);
        }

        return $chart;
    }

    public function profileSettings()
    {
        return view(theme('dashboard.settings.profile'), ['title' => __t('profile_settings')]);
    }

    public function profileSettingsPost(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'job_title' => ['nullable', 'string', 'max:220'],
            'gender' => ['nullable', Rule::in(['male', 'female', 'other'])],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:191'],
            'address_2' => ['nullable', 'string', 'max:191'],
            'city' => ['nullable', 'string', 'max:191'],
            'zip_code' => ['nullable', 'string', 'max:50'],
            'postcode' => ['nullable', 'string', 'max:191'],
            'website' => ['nullable', 'url', 'max:191'],
            'country_id' => ['nullable', 'integer', 'exists:countries,id'],
            'date_of_birth' => ['nullable', 'date'],
            'about_me' => ['nullable', 'string', 'max:5000'],
            'photo' => ['nullable', 'integer'],
            'social' => ['nullable', 'array'],
            'social.*' => ['nullable', 'string', 'max:191'],
        ]);

        // Email, company, role, status and password are deliberately NOT editable here.
        $user = Auth::user();
        $user->fill(collect($data)->except('social')->all());
        $user->about_me = clean_html($data['about_me'] ?? null);
        $user->show_achievements = $request->boolean('show_achievements');
        $user->show_on_leaderboard = $user->show_achievements && $request->boolean('show_on_leaderboard');
        $user->save();
        $user->update_option('reduce_motion', $request->boolean('reduce_motion') ? '1' : '');
        $user->update_option('nudge_pending_off', $request->boolean('nudge_pending') ? '' : '1');
        $user->update_option('social', $data['social'] ?? []);

        return back()->with('success', __t('success'));
    }

    public function resetPassword()
    {
        return view(theme('dashboard.settings.reset_password'), ['title' => __t('reset_password')]);
    }

    public function resetPasswordPost(Request $request): RedirectResponse
    {
        $request->validate([
            'old_password' => ['required', 'current_password'],
            'new_password' => ['required', 'confirmed', Password::min(8), 'different:old_password'],
        ]);

        $user = Auth::user();
        $user->password = $request->new_password;
        $user->first_login_success = true;
        $user->save();

        // End every other session of this account (stolen cookies, forgotten devices).
        Auth::logoutOtherDevices($request->new_password);

        return redirect()->route('home')->with('success', __t('password_changed_msg'));
    }

    /**
     * The My learning surveys table: one list of my surveys and my team's, searched, filtered (done or pending, mine or team) and paged on the server.
     *
     * @param  array{participant: Collection<int, array{session: TrainingSession, submission: TrainingSurveySubmission|null, state: string}>, team: Collection<int, array{session: TrainingSession, submission: TrainingSurveySubmission|null, state: string}>}  $lists
     */
    private function surveyTable(array $lists): LengthAwarePaginator
    {
        $request = request();
        $rows = collect($lists['participant']->all())->map(fn ($r) => $r + ['kind' => 'participant'])
            ->concat(collect($lists['team']->all())->map(fn ($r) => $r + ['kind' => 'team']))
            ->sortByDesc(fn ($r) => $r['session']->starts_at)->values();

        $status = (string) $request->query('status', '');
        $kind = (string) $request->query('kind', '');
        $groups = ['done' => ['done', 'not_attended'], 'pending' => ['open', 'upcoming']];
        $rows = $rows->filter(fn (array $r) => ($groups[$status] ?? null) === null || in_array($r['state'], $groups[$status], true))
            ->filter(fn (array $r) => ! in_array($kind, ['participant', 'team'], true) || $r['kind'] === $kind);

        return TableSearch::collection($rows, $request, fn ($r) => $r['session']->title.' '.$r['session']->focus, 10, 'sq', 'sp');
    }

    public function enrolledCourses()
    {
        $user = Auth::user();
        $feed = app(LearnerFeed::class);
        $overviews = app(LearnerOverview::class);
        $overview = $overviews->for($user);

        $mine = TrainingSession::forUser($user)->where('status', '!=', 'draft')->orderBy('starts_at')->limit(200)->get();
        $dayIds = TrainingSessionDay::whereIn('session_id', $mine->pluck('id'))->get(['id', 'session_id'])->groupBy('session_id');
        $attended = TrainingAttendance::where('user_id', $user->id)->whereIn('session_day_id', $dayIds->flatten()->pluck('id'))->pluck('session_day_id')->flip();
        $progress = $mine->mapWithKeys(fn ($s) => [$s->id => ['total' => ($dayIds[$s->id] ?? collect())->count(), 'done' => ($dayIds[$s->id] ?? collect())->filter(fn ($d) => $attended->has($d->id))->count()]]);
        [$upcoming, $past] = $mine->partition(fn ($s) => ($s->ends_at ?? $s->starts_at)?->isFuture() ?? false);
        $trainerIds = TrainingTrainer::where('user_id', $user->id)->pluck('id');
        $runs = $trainerIds->isEmpty() ? collect() : TrainingSession::where('status', 'published')->whereIn('trainer_id', $trainerIds)->whereRaw('coalesce(ends_at, starts_at) >= ?', [now()])->orderBy('starts_at')->limit(10)->get();

        $certificates = Certificate::where('user_id', $user->id)->whereNull('revoked_at')->latest('issued_at')->get();
        $certItems = LearningItem::whereIn('id', $certificates->pluck('learning_item_id'))->get()->keyBy('id');

        $view = view(theme('dashboard.enrolled_courses'), [
            'title' => __t('enrolled_courses'),
            'records' => $feed->records($user),
            'saved' => Course::publish()->whereIn('id', $user->wishlist()->pluck('courses.id'))->get(),
            'counts' => $feed->counts($user),
            'pathData' => PathController::catalogue($user),
            'overview' => $overview,
            'recommended' => $feed->recommended($user, 4),
            'mandatoryIds' => LearningItem::where('mandatory', true)->where('type', 'course')->pluck('source_id')->all(),
            'surveyLists' => $surveyLists = app(SurveyService::class)->listsFor($user),
            'surveyTable' => $this->surveyTable($surveyLists),
            'certByItem' => $certificates->keyBy('learning_item_id'),
            'upcoming' => $upcoming->values(), 'past' => $past->sortByDesc('starts_at')->values()->take(30), 'sessionProgress' => $progress, 'runs' => $runs,
            'certificates' => $certificates, 'certItems' => $certItems,
        ]);
        $overviews->markSeen($user);   // the "New" marks on badges show once

        return $view;
    }

    public function myReviews()
    {
        return view(theme('dashboard.my_reviews'), ['title' => __t('my_reviews')]);
    }

    public function wishlist()
    {
        if (config('lms.theme') === 'summit') {
            return redirect()->route('enrolled_courses');   // saved courses are a tab of My learning
        }

        return view(theme('dashboard.wishlist'), ['title' => __t('wishlist')]);
    }
}
