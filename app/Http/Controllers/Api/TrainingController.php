<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Training\TrainingParticipant;
use App\Models\Training\TrainingSession;
use App\Models\Training\TrainingTrainer;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The sessions a person runs or takes part in, for one year. Replaces the old training-survey endpoint
 * (same answer, but now behind the API token: the old one gave anybody the training history of any e-mail address).
 */
class TrainingController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'email'], 'year' => ['required', 'digits:4']]);
        $email = mb_strtolower($data['email']);
        $user = User::where('email', $email)->first();

        $inYear = fn ($query) => $query->where('status', 'published')->whereYear('starts_at', (int) $data['year'])->orderBy('starts_at');
        $trainerIds = TrainingTrainer::where('email', $email)->pluck('id');

        $asTrainer = $inYear(TrainingSession::query())->where(fn ($q) => $q->whereIn('trainer_id', $trainerIds)->orWhere('trainer_name', $email))->get();
        $asTrainee = $user ? $inYear(TrainingSession::query())->whereIn('id', TrainingParticipant::where('user_id', $user->id)->select('session_id'))->get() : collect();

        $format = fn (TrainingSession $s) => [
            'name' => $s->title,
            'batch_no' => (string) $s->batch_no,
            'start_date_time' => $s->starts_at?->format('d M Y, h:i A'),
            'end_date_time' => $s->ends_at?->format('d M Y, h:i A'),
        ];

        return response()->json([
            'status' => true, 'message' => 'Trainings retrieved successfully', 'email' => $data['email'], 'year' => $data['year'],
            'data' => ['as_trainer' => $asTrainer->map($format)->values(), 'as_trainee' => $asTrainee->map($format)->values()],
        ]);
    }
}
