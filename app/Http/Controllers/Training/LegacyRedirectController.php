<?php

namespace App\Http\Controllers\Training;

use App\Http\Controllers\Controller;
use App\Models\Training\TrainingSession;
use Illuminate\Http\RedirectResponse;

/**
 * Old training-survey URLs, so bookmarks and e-mails sent by the old application keep working after the cut-over.
 * Ids in old URLs are the old application's training ids (training_sessions.legacy_id). Temporary (302) redirects.
 */
class LegacyRedirectController extends Controller
{
    /** Old training id => the new route for that session. */
    public function session(string $route, int $legacyId): RedirectResponse
    {
        $session = TrainingSession::where('legacy_id', $legacyId)->first();

        return $session ? redirect()->route($route, $session->id) : redirect()->route('sessions.index');
    }

    /** Old report names => the new report page. */
    public function report(string $name): RedirectResponse
    {
        $type = ['submission' => 'survey', 'survey' => 'survey', 'training' => 'training', 'learning-impact' => 'impact', 'department' => 'department'][$name] ?? 'overview';

        return redirect()->route('sessions.reports', ['type' => $type]);
    }
}
