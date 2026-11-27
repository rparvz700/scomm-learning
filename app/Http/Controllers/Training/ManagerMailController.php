<?php

namespace App\Http\Controllers\Training;

use App\Http\Controllers\Controller;
use App\Models\Training\TrainingMailBatch;
use App\Models\Training\TrainingMailExclusion;
use App\Services\Training\ManagerMailer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** L&D's monthly manager e-mails: compile, review, send; plus the list of managers who must not get them. */
class ManagerMailController extends Controller
{
    public function index()
    {
        return view('themes.summit.sessions.manager-mail', [
            'batches' => TrainingMailBatch::withCount(['messages', 'messages as sent_count' => fn ($q) => $q->where('status', 'sent')])->latest('id')->limit(30)->get(),
            'exclusions' => TrainingMailExclusion::orderBy('email')->get(),
            'mode' => (string) config('training.mail_mode', 'log'),
            'nextMonth' => now()->addMonth()->format('Y-m'),
        ]);
    }

    public function compile(Request $request, ManagerMailer $mailer): RedirectResponse
    {
        $month = $request->validate(['month' => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/']])['month'];

        return redirect()->route('sessions.manager_mail.show', $mailer->compile($month, Auth::id())->id);
    }

    public function show(int $id)
    {
        $batch = TrainingMailBatch::with(['messages' => fn ($q) => $q->orderBy('name')])->findOrFail($id);

        return view('themes.summit.sessions.manager-mail-batch', ['batch' => $batch, 'mode' => (string) config('training.mail_mode', 'log')]);
    }

    public function send(int $id, ManagerMailer $mailer): RedirectResponse
    {
        $batch = TrainingMailBatch::findOrFail($id);
        abort_unless($batch->status === 'draft', 422);
        $result = $mailer->send($batch);

        return redirect()->route('sessions.manager_mail.show', $batch->id)->with('success', __('ui.sessions.mail_sent_n', $result));
    }

    public function discard(int $id): RedirectResponse
    {
        $batch = TrainingMailBatch::findOrFail($id);
        abort_unless($batch->status === 'draft', 422);
        $batch->update(['status' => 'discarded']);

        return redirect()->route('sessions.manager_mail')->with('success', __('ui.sessions.deleted'));
    }

    public function storeExclusion(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:255'], 'reason' => ['nullable', 'string', 'max:255']]);
        TrainingMailExclusion::updateOrCreate(['email' => mb_strtolower($data['email'])], ['reason' => $data['reason'] ?? null, 'active' => true]);

        return back()->with('success', __('ui.sessions.saved'));
    }

    public function toggleExclusion(int $id): RedirectResponse
    {
        $row = TrainingMailExclusion::findOrFail($id);
        $row->update(['active' => ! $row->active]);

        return back();
    }

    public function destroyExclusion(int $id): RedirectResponse
    {
        TrainingMailExclusion::findOrFail($id)->delete();

        return back()->with('success', __('ui.sessions.deleted'));
    }
}
