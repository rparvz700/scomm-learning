<?php

namespace App\Http\Controllers;

use App\Models\Content;
use App\Models\Course;
use App\Models\LectureNote;
use App\Models\LectureProgress;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Player v2 state: where the learner stopped, and their private notes. Always scoped to the signed-in user and a lecture they may open. */
class PlayerController extends Controller
{
    private function lecture(int $id): Content
    {
        $lecture = Content::where('item_type', 'lecture')->findOrFail($id);
        $this->authorize('access', [Course::findOrFail($lecture->course_id), $lecture]);

        return $lecture;
    }

    public function progress(Request $request, int $content_id): JsonResponse
    {
        $data = $request->validate(['position' => ['required', 'integer', 'min:0', 'max:86400'], 'duration' => ['nullable', 'integer', 'min:0', 'max:86400']]);
        $lecture = $this->lecture($content_id);

        LectureProgress::updateOrCreate(
            ['user_id' => Auth::id(), 'content_id' => $lecture->id],
            ['course_id' => $lecture->course_id, 'position' => $data['position'], 'duration' => $data['duration'] ?? null],
        );

        return response()->json(['ok' => true]);
    }

    public function storeNote(Request $request, int $content_id): JsonResponse
    {
        $data = $request->validate(['position' => ['required', 'integer', 'min:0', 'max:86400'], 'body' => ['required', 'string', 'max:2000']]);
        $lecture = $this->lecture($content_id);

        $note = LectureNote::create(['user_id' => Auth::id(), 'content_id' => $lecture->id, 'position' => $data['position'], 'body' => strip_tags($data['body'])]);

        return response()->json(['id' => $note->id, 'position' => $note->position, 'body' => $note->body], 201);
    }

    public function destroyNote(int $note_id): JsonResponse
    {
        LectureNote::where('user_id', Auth::id())->findOrFail($note_id)->delete();

        return response()->json(['ok' => true]);
    }
}
