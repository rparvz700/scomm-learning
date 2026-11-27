<?php

namespace App\Http\Controllers\Training;

use App\Http\Controllers\Controller;
use App\Models\Training\TrainingKpi;
use App\Models\Training\TrainingParticipant;
use App\Models\Training\TrainingSession;
use App\Models\Training\TrainingSurveySubmission;
use App\Services\Training\SurveyException;
use App\Services\Training\SurveyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** The learning-impact surveys: what a participant or a manager has to answer, and L&D's results. */
class SurveyController extends Controller
{
    public function __construct(private readonly SurveyService $surveys) {}

    /** My surveys live in My learning (a tab); this address leads there. */
    public function index(): RedirectResponse
    {
        return redirect()->route('enrolled_courses', ['tab' => 'surveys']);
    }

    private function state(TrainingSession $session, string $audience, ?TrainingSurveySubmission $submission): string
    {
        return $this->surveys->state($session, $audience, $submission);
    }
    /* ------------------------------------------------------- participant */

    public function take(int $id)
    {
        $user = Auth::user();
        $session = TrainingSession::where('status', 'published')->findOrFail($id);
        abort_unless(TrainingParticipant::where('session_id', $session->id)->where('user_id', $user->id)->exists(), 404);

        $submission = $this->surveys->submissionFor($session, $user, 'participant');

        return view('themes.summit.sessions.survey', [
            'session' => $session, 'audience' => 'participant', 'submission' => $submission, 'state' => $this->state($session, 'participant', $submission),
            'questions' => $this->surveys->questions($session, 'participant')->groupBy(fn ($q) => $q->kpi->name ?? ''),
            'team' => collect(), 'action' => route('sessions.survey.submit', $session->id),
        ]);
    }

    public function submit(Request $request, int $id): RedirectResponse
    {
        $user = Auth::user();
        $session = TrainingSession::where('status', 'published')->findOrFail($id);
        $request->validate(['open_text' => ['nullable', 'string', 'max:2000'], 'answers' => ['nullable', 'array']]);

        try {
            $request->boolean('not_attended')
                ? $this->surveys->markNotAttended($session, $user)
                : $this->surveys->submit($session, $user, 'participant', (array) $request->input('answers', []), $request->input('open_text'));
        } catch (SurveyException $e) {
            return back()->withInput()->withErrors(['survey' => __('ui.sessions.survey_err_'.$e->reason)]);
        }

        return redirect()->route('enrolled_courses', ['tab' => 'surveys'])->with('success', __('ui.sessions.survey_thanks'));
    }

    /* ------------------------------------------------------------ manager */

    public function team(int $id)
    {
        $user = Auth::user();
        $session = TrainingSession::where('status', 'published')->findOrFail($id);
        $team = $this->surveys->team($session, $user);
        $submission = $this->surveys->submissionFor($session, $user, 'manager');
        abort_if($team->isEmpty() && $submission === null, 404);   // a survey already answered stays viewable

        return view('themes.summit.sessions.survey', [
            'session' => $session, 'audience' => 'manager', 'submission' => $submission, 'state' => $this->state($session, 'manager', $submission),
            'questions' => $this->surveys->questions($session, 'manager')->groupBy(fn ($q) => $q->kpi->name ?? ''),
            'team' => $team, 'action' => route('sessions.team_survey.submit', $session->id),
            'teamRows' => $this->surveys->teamProgress($session, $team),
            'teamQuestions' => $this->surveys->questions($session, 'participant')->keyBy('id'),
        ]);
    }

    public function teamSubmit(Request $request, int $id): RedirectResponse
    {
        $session = TrainingSession::where('status', 'published')->findOrFail($id);
        $request->validate(['open_text' => ['nullable', 'string', 'max:2000'], 'answers' => ['nullable', 'array']]);

        try {
            $this->surveys->submit($session, Auth::user(), 'manager', (array) $request->input('answers', []), $request->input('open_text'));
        } catch (SurveyException $e) {
            return back()->withInput()->withErrors(['survey' => __('ui.sessions.survey_err_'.$e->reason)]);
        }

        return redirect()->route('enrolled_courses', ['tab' => 'surveys'])->with('success', __('ui.sessions.survey_thanks'));
    }

    /* ------------------------------------------------------------ results */

    public function results(int $id)
    {
        $session = TrainingSession::findOrFail($id);
        $kpis = TrainingKpi::orderBy('name')->get()->keyBy('id');
        $participants = TrainingParticipant::where('session_id', $session->id)->count();

        $summary = [];
        foreach (['participant', 'manager'] as $audience) {
            $rows = TrainingSurveySubmission::with('user')->where('session_id', $session->id)->where('audience', $audience)->get();
            $submitted = $rows->where('status', TrainingSurveySubmission::SUBMITTED);
            $kpiMeans = [];
            foreach ($submitted as $row) {
                foreach ((array) $row->kpi_scores as $kpiId => $score) {
                    $kpiMeans[$kpiId][] = (float) $score;
                }
            }
            $summary[$audience] = [
                'submitted' => $submitted->count(), 'not_attended' => $rows->where('status', TrainingSurveySubmission::NOT_ATTENDED)->count(),
                'pending' => $audience === 'participant' ? max(0, $participants - $rows->filter->isDone()->count()) : $rows->where('status', TrainingSurveySubmission::PENDING)->count(),
                'index' => $submitted->isNotEmpty() ? round($submitted->avg('average_index'), 2) : null,
                'kpis' => collect($kpiMeans)->map(fn ($values) => round(array_sum($values) / count($values), 2))->sortKeys(),
                'comments' => $submitted->filter(fn ($r) => filled($r->open_text))->values(),
            ];
        }

        return view('themes.summit.sessions.results', compact('session', 'kpis', 'summary', 'participants'));
    }
}
