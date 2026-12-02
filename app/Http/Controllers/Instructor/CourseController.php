<?php

namespace App\Http\Controllers\Instructor;

use App\Http\Controllers\Concerns\ResolvesOwnedRecords;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Content;
use App\Models\Course;
use App\Models\Section;
use App\Services\AttachmentService;
use App\Services\CourseEnrollmentService;
use App\Services\Courses\CourseReviewService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/** Course authoring: information, curriculum (sections & lectures), enrolment rules, drip and publishing. */
class CourseController extends Controller
{
    use ResolvesOwnedRecords;

    public function create()
    {
        $title = __t('create_new_course');
        $categories = Category::parent()->get();

        return view(theme('dashboard.courses.create_course'), compact('title', 'categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'topic_id' => ['required', 'integer', 'exists:categories,id'],
            'short_description' => ['nullable', 'string', 'max:220'],
            'level' => ['nullable', 'integer', 'between:0,4'],
            'thumbnail_id' => ['nullable', 'integer'],
        ]);

        $user = Auth::user();
        $category = Category::findOrFail($request->category_id);

        $course = Course::create([
            'user_id' => $user->id,
            'title' => clean_text($request->title),
            'slug' => unique_slug($request->title),
            'short_description' => clean_text($request->short_description),
            'category_id' => $request->topic_id,
            'parent_category_id' => $category->category_id,
            'second_category_id' => $category->id,
            'thumbnail_id' => $request->thumbnail_id,
            'level' => $request->level,
            'last_updated_at' => Carbon::now(),
        ] + $this->videoData($request));

        $course->instructors()->attach($user->id, ['added_at' => Carbon::now()]);

        return redirect(route('edit_course_information', $course->id));
    }

    public function information(int $course_id)
    {
        $title = __t('information');
        $course = $this->manageableCourse($course_id);
        $categories = Category::parent()->get();
        $topics = Category::whereCategoryId($course->second_category_id)->get();

        return view(theme('dashboard.courses.information'), compact('title', 'course', 'categories', 'topics'));
    }

    public function informationPost(Request $request, int $course_id, CourseEnrollmentService $enrollments): RedirectResponse
    {
        $course = $this->manageableCourse($course_id);

        $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'short_description' => ['nullable', 'string', 'max:220'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'topic_id' => ['required', 'integer', 'exists:categories,id'],
            'level' => ['nullable', 'integer', 'between:0,4'],
            'company' => ['nullable', Rule::in(array_merge(['all'], array_keys(config('lms.companies'))))],
            'est_completion_date' => ['nullable', 'date'],
            'email' => ['nullable', 'array', 'max:500'],
            'email.*' => ['email'],
        ]);

        $category = Category::findOrFail($request->category_id);

        $course->update([
            'title' => clean_text($request->title),
            'short_description' => clean_text($request->short_description),
            'description' => clean_html($request->description),
            'benefits' => clean_html($request->benefits),
            'requirements' => clean_html($request->requirements),
            'thumbnail_id' => $request->thumbnail_id,
            'category_id' => $request->topic_id,
            'parent_category_id' => $category->category_id,
            'second_category_id' => $category->id,
            'level' => $request->level,
            'est_completion_date' => $request->est_completion_date,
            'company' => $request->company ?: 'all',
        ] + $this->videoData($request));

        // Bulk enrol by e-mail: queued notification mails, one transaction for the rows.
        if ($request->filled('email')) {
            $enrollments->enrollByEmail($course, $request->input('email'));
        }

        return $request->save === 'save_next'
            ? redirect(route('edit_course_curriculum', $course_id))
            : redirect()->back();
    }

    /* ----------------------------------------------------------- curriculum */

    public function curriculum(int $course_id)
    {
        if (config('lms.theme') === 'summit') {
            $this->manageableCourse($course_id);

            return redirect()->route('studio.outline', $course_id);
        }

        $title = __t('curriculum');
        $course = $this->manageableCourse($course_id);

        return view(theme('dashboard.courses.curriculum'), compact('title', 'course'));
    }

    public function newSection(int $course_id)
    {
        $course = $this->manageableCourse($course_id);
        if (config('lms.theme') === 'summit') {
            return redirect()->route('studio.outline', $course->id);   // sections are added in the course studio
        }

        $title = __t('curriculum');

        return view(theme('dashboard.courses.new_section'), compact('title', 'course'));
    }

    public function newSectionPost(Request $request, int $course_id): RedirectResponse
    {
        $course = $this->manageableCourse($course_id);
        $request->validate(['section_name' => ['required', 'string', 'max:191']]);

        Section::create([
            'course_id' => $course->id,
            'section_name' => clean_text($request->section_name),
            'sort_order' => (int) Section::where('course_id', $course->id)->max('sort_order') + 1,
        ]);

        return redirect(route('edit_course_curriculum', $course->id));
    }

    public function updateSection(Request $request, int $id): void
    {
        $section = $this->manageableSection($id);
        $request->validate(['section_name' => ['required', 'string', 'max:191']]);

        $section->update(['section_name' => clean_text($request->section_name)]);
    }

    public function deleteSection(Request $request): array
    {
        $section = $this->manageableSection($request->section_id);
        $course = $section->course;

        DB::transaction(function () use ($section) {
            Content::where('section_id', $section->id)->get()->each(fn (Content $item) => $item->deleteWithDependencies());
            $section->delete();
        });

        $course->sync_everything();

        return ['success' => true];
    }

    public function newLecture(Request $request, int $course_id): array
    {
        $course = $this->manageableCourse($course_id);

        $validation = Validator::make($request->input(), [
            'title' => ['required', 'string', 'max:191'],
            'section_id' => ['required', Rule::exists('sections', 'id')->where('course_id', $course->id)],
        ]);

        if ($validation->fails()) {
            return ['success' => false, 'error_msg' => $this->ajaxErrorHtml($validation->errors()->toArray())];
        }

        $lecture = Content::create([
            'user_id' => Auth::id(),
            'course_id' => $course->id,
            'section_id' => $request->section_id,
            'title' => clean_text($request->title),
            'slug' => unique_slug($request->title, 'Content'),
            'text' => clean_html($request->description),
            'item_type' => 'lecture',
            'status' => 1,
            'sort_order' => next_curriculum_item_id($course->id),
            'is_preview' => $request->boolean('is_preview'),
        ]);
        $lecture->save_and_sync();

        return ['success' => true, 'item_id' => $lecture->id];
    }

    public function loadContents(Request $request): array
    {
        $section = $this->manageableSection($request->section_id);

        return ['success' => true, 'html' => view_template_part('dashboard.courses.section-items', compact('section'))];
    }

    public function updateLecture(Request $request, int $course_id, int $item_id): array
    {
        $course = $this->manageableCourse($course_id);
        $item = Content::where('course_id', $course->id)->where('item_type', 'lecture')->findOrFail($item_id);

        $validation = Validator::make($request->input(), ['title' => ['required', 'string', 'max:191']]);
        if ($validation->fails()) {
            return ['success' => false, 'error_msg' => $this->ajaxErrorHtml($validation->errors()->toArray())];
        }

        $item->save_and_sync([
            'title' => clean_text($request->title),
            'slug' => unique_slug($request->title, 'Content', $item->id),
            'text' => clean_html($request->description),
            'is_preview' => $request->boolean('is_preview'),
        ] + $this->videoData($request));

        app(AttachmentService::class)->attachMedia($item, (array) $request->attachments, Auth::id());

        return ['success' => true];
    }

    public function editItem(Request $request): array
    {
        $item = $this->manageableContent($request->item_id);

        $form_html = match ($item->item_type) {
            'lecture' => view_template_part('dashboard.courses.edit_lecture_form', compact('item')),
            'quiz' => view_template_part('dashboard.courses.quiz.edit_quiz', compact('item')),
            'assignment' => view_template_part('dashboard.courses.edit_assignment_form', compact('item')),
            default => '',
        };

        return ['success' => true, 'form_html' => $form_html];
    }

    public function deleteItem(Request $request): array
    {
        $item = $this->manageableContent($request->item_id);
        $course = $item->course;

        $item->deleteWithDependencies();
        $course->sync_everything();

        return ['success' => true];
    }

    /* ---------------------------------------------- enrolment rules, drip, publish */

    public function enrollment(int $course_id)
    {
        $title = __t('enrollment');
        $course = $this->manageableCourse($course_id);

        return view(theme('dashboard.courses.enrollment'), compact('title', 'course'));
    }

    public function enrollmentPost(Request $request, int $course_id): RedirectResponse
    {
        $course = $this->manageableCourse($course_id);

        $course->update([
            'require_login' => $request->boolean('require_login'),
            'require_enroll' => $request->boolean('require_enroll'),
            'require_approval' => $request->boolean('require_approval'),
        ]);

        return back()->with('success', __t('success'));
    }

    public function drip(int $course_id)
    {
        $title = __t('drip_content');
        $course = $this->manageableCourse($course_id);

        return view(theme('dashboard.courses.drip'), compact('title', 'course'));
    }

    public function dripPost(Request $request, int $course_id): RedirectResponse
    {
        $course = $this->manageableCourse($course_id);

        $request->validate(['section' => ['required', 'array']]);

        $allowed = ['unlock_date', 'unlock_days'];

        foreach ($request->section as $sectionId => $sectionData) {
            Section::where('course_id', $course->id)->whereKey($sectionId)->update(Arr::only($sectionData, $allowed));

            foreach ((array) Arr::get($sectionData, 'content') as $contentId => $contentData) {
                Content::where('course_id', $course->id)->whereKey($contentId)->update(Arr::only($contentData, $allowed));
            }
        }

        return back()->with('success', __t('drip_preference_saved'));
    }

    public function publish(int $course_id)
    {
        $title = __t('publish_course');
        $course = $this->manageableCourse($course_id);

        return view(theme('dashboard.courses.publish'), compact('title', 'course'));
    }

    public function publishPost(Request $request, int $course_id): RedirectResponse
    {
        $course = $this->manageableCourse($course_id);

        if ($request->publish_btn === 'publish') {
            // Instructors publish directly only if the admin allows it, otherwise the course waits for approval.
            $course->status = (Auth::user()->isAdmin() || get_option('lms_settings.instructor_can_publish_course')) ? 1 : 2;
            if ($course->status === 1 && ! $course->published_at) {
                $course->published_at = Carbon::now();
            }
        } elseif ($request->publish_btn === 'unpublish') {
            $course->status = 4;
        }

        $course->save();

        if ($request->publish_btn === 'publish' && $course->status === 2) {
            app(CourseReviewService::class)->submitted($course, Auth::user());
        }

        return back();
    }

    public function myCourses()
    {
        if (config('lms.theme') === 'summit') {
            return redirect()->route('studio.index');
        }

        return view(theme('dashboard.my_courses'), ['title' => __t('my_courses')]);
    }

    public function myCoursesReviews()
    {
        return view(theme('dashboard.my_courses_reviews'), ['title' => __t('my_courses_reviews')]);
    }

    /** Intro video settings posted by the course/lecture forms (source "-1" = none). */
    private function videoData(Request $request): array
    {
        if (! $request->has('video')) {
            return [];
        }

        return ['video_src' => $request->input('video.source') === '-1' ? null : json_encode($request->input('video'))];
    }
}
