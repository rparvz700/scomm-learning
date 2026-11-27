<?php

namespace App\Http\Controllers;

use App\Models\Training\TrainingSession;
use App\Services\Nudges;
use App\Services\Training\AttendanceService;
use App\Services\Training\CheckInException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** The data behind the sign-in pop-ups (pending list, live check-in) and the PIN box inside the pop-up. */
class NudgeController extends Controller
{
    public function index(Request $request, Nudges $nudges): JsonResponse
    {
        return response()->json($nudges->for(Auth::user(), $request->boolean('poll')))->header('Cache-Control', 'no-store');
    }

    public function checkIn(Request $request, int $id, AttendanceService $service): JsonResponse
    {
        $request->validate(['pin' => ['required', 'digits:6']]);
        abort_unless(Nudges::checkinEnabled(), 404);
        try {
            $service->checkIn(TrainingSession::where('status', 'published')->findOrFail($id), Auth::user(), (string) $request->input('pin'));
        } catch (CheckInException $e) {
            return response()->json(['ok' => false, 'message' => __('ui.sessions.checkin_'.$e->reason)], 422);
        }

        return response()->json(['ok' => true, 'message' => __('ui.sessions.checkin_done')]);
    }
}
