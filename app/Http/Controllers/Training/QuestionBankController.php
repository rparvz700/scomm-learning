<?php

namespace App\Http\Controllers\Training;

use App\Http\Controllers\Controller;
use App\Models\Training\TrainingKpi;
use App\Models\Training\TrainingSurveyAnswer;
use App\Models\Training\TrainingSurveyQuestion;
use App\Support\TableSearch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** L&D's KPIs and the questions that measure them (sessions.manage): a list and a form page for each, as in the original survey app. */
class QuestionBankController extends Controller
{
    /* ------------------------------------------------------------ questions */

    public function index(Request $request)
    {
        $questions = TableSearch::paginate(
            TrainingSurveyQuestion::with('kpi')->withCount('answers')->latest('id'),
            $request, ['question', 'focus', 'kpi.name'],
        );

        return view('themes.summit.sessions.questions', ['questions' => $questions]);
    }

    public function createQuestion()
    {
        return view('themes.summit.sessions.question-form', ['question' => new TrainingSurveyQuestion(['audience' => 'participant']), 'kpis' => TrainingKpi::orderBy('name')->get(), 'focuses' => SessionAdminController::FOCUS]);
    }

    public function editQuestion(int $id)
    {
        $question = TrainingSurveyQuestion::withCount('answers')->findOrFail($id);

        return view('themes.summit.sessions.question-form', ['question' => $question, 'kpis' => TrainingKpi::orderBy('name')->get(), 'focuses' => SessionAdminController::FOCUS]);
    }

    public function storeQuestion(Request $request): RedirectResponse
    {
        TrainingSurveyQuestion::create($this->questionData($request));

        return redirect()->route('sessions.questions')->with('success', __('ui.qbank.question_created'));
    }

    public function updateQuestion(Request $request, int $id): RedirectResponse
    {
        TrainingSurveyQuestion::findOrFail($id)->update($this->questionData($request));

        return redirect()->route('sessions.questions')->with('success', __('ui.qbank.question_updated'));
    }

    public function destroyQuestion(int $id): RedirectResponse
    {
        $question = TrainingSurveyQuestion::findOrFail($id);
        if (TrainingSurveyAnswer::where('question_id', $question->id)->exists()) {
            return back()->with('error', __('ui.sessions.question_in_use'));
        }
        $question->delete();

        return redirect()->route('sessions.questions')->with('success', __('ui.sessions.deleted'));
    }

    /* ----------------------------------------------------------------- KPIs */

    public function kpiIndex(Request $request)
    {
        $kpis = TableSearch::paginate(TrainingKpi::withCount('questions')->latest('id'), $request, ['name', 'description']);

        return view('themes.summit.sessions.kpis', ['kpis' => $kpis]);
    }

    public function createKpi()
    {
        return view('themes.summit.sessions.kpi-form', ['kpi' => new TrainingKpi]);
    }

    public function editKpi(int $id)
    {
        return view('themes.summit.sessions.kpi-form', ['kpi' => TrainingKpi::withCount('questions')->findOrFail($id)]);
    }

    public function storeKpi(Request $request): RedirectResponse
    {
        TrainingKpi::create($this->kpiData($request));

        return redirect()->route('sessions.kpis')->with('success', __('ui.qbank.kpi_created'));
    }

    public function updateKpi(Request $request, int $id): RedirectResponse
    {
        TrainingKpi::findOrFail($id)->update($this->kpiData($request));

        return redirect()->route('sessions.kpis')->with('success', __('ui.qbank.kpi_updated'));
    }

    public function destroyKpi(int $id): RedirectResponse
    {
        $kpi = TrainingKpi::withCount('questions')->findOrFail($id);
        if ($kpi->questions_count > 0) {
            return back()->with('error', __('ui.sessions.kpi_in_use'));
        }
        $kpi->delete();

        return redirect()->route('sessions.kpis')->with('success', __('ui.sessions.deleted'));
    }

    /** @return array<string, mixed> */
    private function kpiData(Request $request): array
    {
        return $request->validate(['name' => ['required', 'string', 'max:255'], 'description' => ['nullable', 'string', 'max:1000'], 'weight' => ['required', 'numeric', 'min:0', 'max:100']]);
    }

    /** @return array<string, mixed> */
    private function questionData(Request $request): array
    {
        $data = $request->validate([
            'question' => ['required', 'string', 'max:1000'], 'kpi_id' => ['required', Rule::exists('training_kpis', 'id')],
            'audience' => ['required', Rule::in(['participant', 'manager'])], 'focus' => ['nullable', 'string', 'max:100'],
        ]);
        $data['focus'] = ($data['focus'] ?? '') === '' ? null : $data['focus'];

        return $data;
    }
}
