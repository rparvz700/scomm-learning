<?php

namespace App\Http\Controllers\Instructor;

use App\Http\Controllers\Concerns\ResolvesOwnedRecords;
use App\Http\Controllers\Controller;
use App\Models\Attachment;
use App\Models\Content;
use App\Models\Section;
use App\Services\AttachmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/** Curriculum ordering, assignments and attachments. */
class CurriculumController extends Controller
{
    use ResolvesOwnedRecords;

    /** Drag & drop ordering of sections and their items. */
    public function sort(Request $request): void
    {
        $request->validate(['sections' => ['required', 'array']]);

        DB::transaction(function () use ($request) {
            $itemOrder = 1;

            foreach ($request->sections as $position => $section) {
                $sectionModel = $this->manageableSection(Arr::get($section, 'section_id'));
                $sectionModel->update(['sort_order' => $position]);

                foreach ((array) Arr::get($section, 'item_ids') as $itemId) {
                    // Items can only be moved inside the course that owns the section.
                    Content::where('course_id', $sectionModel->course_id)->whereKey($itemId)
                        ->update(['section_id' => $sectionModel->id, 'sort_order' => $itemOrder++]);
                }
            }
        });
    }

    public function newAssignment(Request $request, int $course_id): array
    {
        $course = $this->manageableCourse($course_id);

        $validation = Validator::make($request->input(), [
            'title' => ['required', 'string', 'max:191'],
            'section_id' => ['required', Rule::exists('sections', 'id')->where('course_id', $course->id)],
        ]);
        if ($validation->fails()) {
            return ['success' => false, 'error_msg' => $this->ajaxErrorHtml($validation->errors()->toArray())];
        }

        $assignment = Content::create([
            'user_id' => Auth::id(),
            'course_id' => $course->id,
            'section_id' => $request->section_id,
            'title' => clean_text($request->title),
            'slug' => unique_slug($request->title, 'Content'),
            'text' => clean_html($request->description),
            'item_type' => 'assignment',
            'status' => 1,
            'sort_order' => next_curriculum_item_id($course->id),
            'options' => json_encode($request->assignment_option),
        ]);

        app(AttachmentService::class)->attachMedia($assignment, (array) $request->attachments, Auth::id());

        return ['success' => true, 'item_id' => $assignment->id];
    }

    public function updateAssignment(Request $request, int $course_id, int $assignment_id): array
    {
        $course = $this->manageableCourse($course_id);
        $item = Content::where('course_id', $course->id)->where('item_type', 'assignment')->findOrFail($assignment_id);

        $validation = Validator::make($request->input(), ['title' => ['required', 'string', 'max:191']]);
        if ($validation->fails()) {
            return ['success' => false, 'error_msg' => $this->ajaxErrorHtml($validation->errors()->toArray())];
        }

        $item->update([
            'title' => clean_text($request->title),
            'slug' => unique_slug($request->title, 'Content', $item->id),
            'text' => clean_html($request->description),
            'options' => json_encode($request->assignment_option),
        ]);

        app(AttachmentService::class)->attachMedia($item, (array) $request->attachments, Auth::id());

        return ['success' => true];
    }

    public function deleteAttachment(Request $request): array
    {
        $attachment = Attachment::findOrFail($request->attachment_id);
        $this->manageableCourse($attachment->belongs_course_id ?: $attachment->course_id);

        $attachment->delete();

        return ['success' => true];
    }
}
