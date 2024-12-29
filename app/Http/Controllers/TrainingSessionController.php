<?php

namespace App\Http\Controllers;

use App\AssignmentSubmission;
use App\Attachment;
use App\Category;
use App\Course;
use App\EvaluationRating;
use App\QuestionBank;
use App\Quiz;
use App\Review;
use App\Section;
use App\Content;
use App\SessionAttendance;
use App\TrainingEvaluation;
use App\TrainingSession;
use App\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;


use Mpdf\Mpdf;
use PDF;
use Crypt;
use Illuminate\Support\Str;


class TrainingSessionController extends Controller
{

    /**
     * @return string
     *
     * View Course
     */

    public function index(){

        $title = "";

        $isEnrolled = false;
        if (Auth::check()){
            $user = Auth::user();

            $trainingSessions = SessionAttendance::where("user_id", "=", $user->id)->get();
//            dd($trainingSessions);

            $title = __t('My Training Sessions');

            return view(theme('dashboard.my_sessions'), compact('title', 'trainingSessions'));

//            $enrolled = $user->isEnrolled($course->id);
//            if ($enrolled){
//                $isEnrolled = $enrolled;
//            }
        }
//        return view(theme('course'), compact('course', 'title', 'isEnrolled'));
    }

    /**
     * @param $slug
     * @param $lecture_id
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\View\View
     *
     * View lecture in full width mode.
     */


    public function create(){
        $title = __t('create_new_course');
        $categories = Category::parent()->get();

        $training_sessions = TrainingSession::all();

        return view(theme('dashboard.training_session.create_training_session'), compact('title', 'training_sessions'));
    }

    public function store(Request $request){
        $rules = [
            'title' => 'required',
        ];
//        dd($request->all());


        $this->validate($request, $rules);


        $user_id = Auth::user()->id;
        $slug = unique_slug($request->title);
        $now = Carbon::now()->toDateTimeString();


        $data = [
            'user_id'           => $user_id,
            'title'             => clean_html($request->title),
            'slug'              => $slug,
            'short_description' => clean_html($request->short_description),
            'session_start_time' => $request->session_start_time,
            'session_end_time' => $request->session_end_time,
            'status' => 1,
            'thumbnail_id'      => $request->thumbnail_id
        ];

        /**
         * save video data
         */

        $training_session = TrainingSession::create($data);

        if($training_session){
            $emails = $request->input('email');
            $userIds = User::whereIn('email', $emails)->pluck('id');
            $dataToInsert = [];
            foreach ($userIds as $userId) {
                $dataToInsert[] = ['user_id' => $userId, 'training_session_id' => $training_session->id];
            }

            DB::table('session_attendance')->insert($dataToInsert);

            $training_session_id = $training_session->id; // Replace with the actual session ID

            $data = [
                [
                    'title' => 'Based on your learning experience, please rate the session',
                    'left_text' => 'Not useful',
                    'right_text' => 'Highly useful',
                    'radio_box_count' => 5,
                    'training_session_id' => $training_session_id,
                ],
                [
                    'title' => 'The topics covered were relevant to me',
                    'left_text' => 'Not relevant',
                    'right_text' => 'Highly relevant',
                    'radio_box_count' => 3,
                    'training_session_id' => $training_session_id,
                ],
                [
                    'title' => 'The trainer was well prepared',
                    'left_text' => 'Not prepared',
                    'right_text' => 'Well prepared',
                    'radio_box_count' => 3,
                    'training_session_id' => $training_session_id,
                ],
            ];

            TrainingEvaluation::insert($data);

        }

        $training_sessions = TrainingSession::all();
        $title = __t('Training Session');
        return redirect()->back()->with('success', "Session Successfully Added!");
        return view(theme('dashboard.training_session.create_training_session'), compact('title', 'training_sessions'))->with('success', "Session Successfull Added!");
    }

    public function update_training_session(Request $request){
        $rules = [
            'title' => 'required',
        ];
//        dd($request->all());


        $this->validate($request, $rules);


        $user_id = Auth::user()->id;
        $slug = unique_slug($request->title);
        $now = Carbon::now()->toDateTimeString();

        $session = TrainingSession::findOrFail($request->session_id);
        if(!isset($session)){
            return redirect()->back()->with('error', "No Training Data Found!");
        }


        $session->title = clean_html($request->title);
        $session->short_description = clean_html($request->short_description);
        $session->session_start_time = $request->session_start_time;
        $session->session_end_time = $request->session_end_time;
        $session->save();

        if($session){
            $emails = $request->input('email');
            $userIds = User::whereIn('email', $emails)->pluck('id');
            if(count($userIds) > 0){
                $dataToInsert = [];
                foreach ($userIds as $userId) {
                    $dataToInsert[] = ['user_id' => $userId, 'training_session_id' => $session->id];
                }

                SessionAttendance::where("training_session_id", $session->id)->delete();

                DB::table('session_attendance')->insert($dataToInsert);
            }



        }

        return redirect()->back()->with('success', "Session Successfull Updated!");
    }


    public function edit_session_form(Request $request){
        $trainingSession = TrainingSession::findOrFail($request->training_session_id);

        $title = __t('Edit Training Session');
        $html = view_template_part( 'dashboard.training_session.edit_training_session', compact('title', 'trainingSession'));
        return ['success' => 1, 'html' => $html];
    }
    public function show_attendance_detail(Request $request){
        $trainingSession = TrainingSession::findOrFail($request->training_session_id);
        $attendance = $trainingSession->attendance;

        $html = view_template_part( 'dashboard.training_session.attendance_detail', compact('attendance', 'trainingSession'));
        return ['success' => 1, 'html' => $html];
    }
    public function show_evaluation_summary(Request $request){
        $session_id = $request->training_session_id;

        $trainingSession = TrainingSession::findOrFail($request->training_session_id);
//        $trainingEvalutation = TrainingEvaluation::whereTrainingSessionId($request->training_session_id)->get();
        $evaluationData = TrainingEvaluation::where("training_session_id", "=", $request->training_session_id)->get();
        //dd(count($evaluationData));

        $summary = $trainingSession->evaluation_summary;

        $topicRatings = [];

        foreach ($summary as $evaluation) {
            $ratingData = json_decode($evaluation->rating, true);

            foreach ($ratingData['rating'] as $topicId => $rating) {
                if (!isset($topicRatings[$topicId][$rating])) {
                    $topicRatings[$topicId][$rating] = 1;
                } else {
                    $topicRatings[$topicId][$rating]++;
                }
            }
        }

        /*$chartData = [];

        foreach ($topicRatings as $topicId => $ratings) {
            $data = [
                'labels' => array_keys($ratings), // Rating values (e.g., 1, 2, 3, ...)
                'data' => array_values($ratings), // Count of each rating for the topic
            ];

            $chartData[$topicId] = $data;
        }*/

        $chartData = [];

        foreach ($topicRatings as $topicId => $ratings) {
            $data = [
                'labels' => array_keys($ratings), // Rating values (e.g., 1, 2, 3, ...)
                'data' => array_values($ratings), // Count of each rating for the topic
                'topic' => TrainingEvaluation::whereTrainingSessionId($session_id)->whereId($topicId)->first()->title, // Count of each rating for the topic
                'rating_box_count' => TrainingEvaluation::whereTrainingSessionId($session_id)->whereId($topicId)->first()->radio_box_count, // Count of each rating for the topic
            ];

            $chartData[$topicId] = $data;
        }

        $feedbacks = EvaluationRating::whereEvaluationId($session_id)->pluck('optional_feedback');


        //dd($comments);
//        $$dataSet = [];



        //dd($summary[0]->get_option('rating'));
        $attendance = $trainingSession->attendance;


        $title = __t('Training Evaluation Summary');
        return view(theme('dashboard.training_session.evaluation_summary'), compact('title', 'chartData', 'feedbacks'));

        $html = view_template_part( 'dashboard.training_session.evaluation_summary', compact('attendance', 'trainingSession'));
        return ['success' => 1, 'html' => $html];
    }


    public function show_evaluation_form(Request $request){
        $trainingSession = TrainingSession::findOrFail($request->training_session_id);
        $attendance = $trainingSession->attendance;


        $evaluationData = TrainingEvaluation::where("training_session_id", "=", $request->training_session_id)->get();

        $html = view_template_part( 'dashboard.training_session.evaluation_form', compact('attendance', 'trainingSession', 'evaluationData'));
        return ['success' => 1, 'html' => $html];
    }

    public function store_evaluation_form(Request $request){

        $user_id = Auth::user()->id;

        $session_id = $request->session_id;

        $r = EvaluationRating::whereEvaluationId($session_id)->whereUserId($user_id)->first();
        if($r){
            return redirect()->back()->with('error', __t('Already exists...'));
        }

        $evaluationData = TrainingEvaluation::where("training_session_id", "=", $session_id)->get();

        $evRating = new EvaluationRating();
        $evRating->user_id = $user_id;
        $evRating->evaluation_id = $session_id;
        $evRating->optional_feedback = $request['optional_feedback'];
//        dd("test");
        $evRating->save();



        $ratings = array();

        foreach ($evaluationData as $ed){
            $rating[''.$ed->id] = $request['rating'.$ed->id];
        }

        $evRating->update_option('rating', $rating);

        // Change evaluation status in attendance
        $training_att = SessionAttendance::whereTrainingSessionId($session_id)->whereUserId($user_id)->first();
//        dd($training_att);
        if(isset($training_att)){
            $training_att->evaluation_status = 'success';
            $training_att->save();
        }


        return redirect()->back()->with('success', __t('Successfully submitted...'));
    }

    public function change_attendance_status(Request $request){
        $trainingSessionAttendance = SessionAttendance::findOrFail($request->training_attendance_id);
        //$attendance = $trainingSessionAttendance->attendance;
        if($trainingSessionAttendance){
            if($trainingSessionAttendance->status == "success"){
                $trainingSessionAttendance->status = "pending";
                $trainingSessionAttendance->attended_at = "";
                $trainingSessionAttendance->save();
                return ['success' => 1, 'status'=>'pending'];
            } else {
                $now = Carbon::now()->toDateTimeString();
                $trainingSessionAttendance->status = "success";
                $trainingSessionAttendance->attended_at = $now;
                $trainingSessionAttendance->save();
                return ['success' => 1, 'status'=>'success'];
            }
        }

        //$html = view_template_part( 'dashboard.training_session.attendance_detail', compact('attendance', 'trainingSessionAttendance'));
        return ['success' => 1];
    }

    public function information($course_id){
        $title = __t('information');
        $course = Course::find($course_id);
        if ( ! $course || ! $course->i_am_instructor){
            abort(404);
        }
        $categories = Category::parent()->get();
        $topics = Category::whereCategoryId($course->second_category_id)->get();
        return view(theme('dashboard.courses.information'), compact('title', 'course', 'categories', 'topics'));
    }

    public function informationPost( Request $request, $course_id){
        // dd($request->all());
        $rules = [
            'title'             => 'required|max:120',
            'short_description' => 'max:220',
            'category_id'       => 'required',
            'topic_id'       => 'required',
        ];
        $this->validate($request, $rules);

        $course = Course::find($course_id);
        if ( ! $course || ! $course->i_am_instructor){
            abort(404);
        }
        $category = Category::find($request->category_id);

        $data = [
            'title'             => clean_html($request->title),
            'short_description' => clean_html($request->short_description),
            'description'       => clean_html($request->description),
            'benefits'          => clean_html($request->benefits),
            'requirements'      => clean_html($request->requirements),
            'thumbnail_id'      => $request->thumbnail_id,
            'category_id'       => $request->topic_id,
            'parent_category_id' => $category->category_id,
            'second_category_id' => $category->id,
            'level'             => $request->level,
            'est_completion_date' => $request->est_completion_date,
            'company'             => $request->company
        ];
        /**
         * save video data
         */
        $video_source = $request->input('video.source');
        if ($video_source === '-1'){
            $data['video_src'] = null;
        }else{
            $data['video_src'] = json_encode($request->video);
        }

        $course->update($data);

        if ($request->save === 'save_next')
            return redirect(route('edit_course_curriculum', $course_id));
        return redirect()->back();
    }

    public function curriculum($course_id){
        $title = __t('curriculum');
        $course = Course::find($course_id);
        if ( ! $course || ! $course->i_am_instructor){
            abort(404);
        }

        /*$enabled_question_banks = QuestionBank::whereQuizId(50)->whereStatus(1)->get();

        //dd($quiz);

        $enabled_question_bank_ids = $enabled_question_banks->pluck('id')->toArray();
        //dd($enabled_question_bank_ids);


        if(!empty($enabled_question_bank_ids)){
            //dd('not empty');
            $quiz = Quiz::find(50);
            $question = $quiz->questions()->whereIn('question_bank_id', $enabled_question_bank_ids)->get()->random();
            //$question = $quiz->questions()->whereIn('question_bank_id', $enabled_question_bank_ids)->orderBy('sort_order', "asc")->get();
            dd($question);
            //$question = $quiz->questions()->whereIn('question_bank_id', $enabled_question_bank_ids)->get();
        } else {
            dd('empty');
        }



        dd($question->random());*/

        //$questions = \App\Question::where("quiz_id", 50)->orderBy('question_bank_id', 'asc')->get();

        /*$quiz = \App\Quiz::find(50);
        $questions = $quiz->questions;

        dd($questions);*/

        return view(theme('dashboard.courses.curriculum'), compact('title', 'course'));
    }


    public function newSection($course_id){
        $title = __t('curriculum');
        $course = Course::find($course_id);
        return view(theme('dashboard.courses.new_section'), compact('title', 'course'));
    }

    public function newSectionPost(Request $request, $course_id){
        $rules = [
            'section_name' => 'required',
        ];
        $this->validate($request, $rules);

        Section::create([
                'course_id' => $course_id,
                'section_name' => clean_html($request->section_name)
            ]
        );
        return redirect(route('edit_course_curriculum', $course_id));
    }

    /**
     * @param Request $request
     * @param $id
     * @throws \Illuminate\Validation\ValidationException
     *
     * Update the section
     */
    public function updateSection(Request $request, $id){
        $rules = [
            'section_name' => 'required',
        ];
        $this->validate($request, $rules);

        Section::whereId($id)->update(['section_name' => clean_html($request->section_name)]);
    }

    public function deleteSection(Request $request){
        if(config('app.is_demo')) return ['success' => false, 'msg' => __t('demo_restriction')];

        $section = Section::find($request->section_id);
        $course = $section->course;

        Content::query()->where('section_id', $request->section_id)->delete();
        $section->delete();
        $course->sync_everything();

        return ['success' => true];
    }

    public function newLecture(Request $request, $course_id){
        $rules = [
            'title' => 'required'
        ];

        $validation = Validator::make($request->input(), $rules);

        if ($validation->fails()){
            $errors = $validation->errors()->toArray();

            $error_msg = "<div class='alert alert-danger mb-3'>";
            foreach ($errors as $error){
                $error_msg .= "<p class='m-0'>{$error[0]}</p>";
            }
            $error_msg .= "</div>";

            return ['success' => false, 'error_msg' => $error_msg];
        }

        $user_id = Auth::user()->id;

        $lesson_slug = unique_slug($request->title, 'Content');
        $sort_order = next_curriculum_item_id($course_id);

        $data = [
            'user_id'       => $user_id,
            'course_id'     => $course_id,
            'section_id'    => $request->section_id,
            'title'         => clean_html($request->title),
            'slug'          => $lesson_slug,
            'text'          => clean_html($request->description),
            'item_type'     => 'lecture',
            'status'        => 1,
            'sort_order'   => $sort_order,
            'is_preview'    => $request->is_preview,
        ];

        $lecture = Content::create($data);
        $lecture->save_and_sync();

        return ['success' => true, 'item_id' => $lecture->id];
    }

    public function loadContents(Request $request){
        $section = Section::find($request->section_id);

        $html = view_template_part('dashboard.courses.section-items', compact('section'));

        return ['success' => true, 'html' => $html];
    }

    public function updateLecture(Request $request, $course_id, $item_id){
        $rules = [
            'title' => 'required'
        ];
        $validation = Validator::make($request->input(), $rules);

        if ($validation->fails()){
            $errors = $validation->errors()->toArray();
            $error_msg = "<div class='alert alert-danger mb-3'>";
            foreach ($errors as $error){
                $error_msg .= "<p class='m-0'>{$error[0]}</p>";
            }
            $error_msg .= "</div>";
            return ['success' => false, 'error_msg' => $error_msg];
        }

        $user_id = Auth::user()->id;

        $lesson_slug = unique_slug($request->title, 'Content', $item_id);
        $data = [
            'title'         => clean_html($request->title),
            'slug'          => $lesson_slug,
            'text'          => clean_html($request->description),
            'is_preview'    => clean_html($request->is_preview),
        ];

        /**
         * save video data
         */
        $video_source = $request->input('video.source');
        if ($video_source === '-1'){
            $data['video_src'] = null;
        }else{
            $data['video_src'] = json_encode($request->video);
        }

        $item = Content::find($item_id);
        $item->save_and_sync($data);

        /**
         * Save Attachments if any
         */
        $attachments = array_filter( (array) $request->attachments);
        if (is_array($attachments) && count($attachments) ){
            foreach ($attachments as $media_id){
                $hash = strtolower(str_random(13).substr(time(),4).str_random(13));
                Attachment::create(['belongs_course_id' => $item->course_id, 'content_id' => $item->id, 'user_id' => $user_id, 'media_id' => $media_id, 'hash_id' => $hash ]);
            }
        }

        return ['success' => true];
    }


    public function editItem(Request $request){
        $item_id = $request->item_id;
        $item = Content::find($item_id);

        $form_html = '';

        if ($item->item_type === 'lecture'){
            $form_html = view_template_part( 'dashboard.courses.edit_lecture_form', compact('item'));
        }elseif ($item->item_type === 'quiz'){
            $form_html = view_template_part( 'dashboard.courses.quiz.edit_quiz', compact('item'));
        }elseif ($item->item_type === 'assignment'){
            $form_html = view_template_part( 'dashboard.courses.edit_assignment_form', compact('item'));
        }

        return ['success' => true, 'form_html' => $form_html];
    }

    public function deleteItem(Request $request){
        $item_id = $request->item_id;
        Content::destroy($item_id);
        return ['success' => true];
    }

    public function pricing($course_id){
        $title = __t('course_pricing');
        $course = Course::find($course_id);
        if ( ! $course || ! $course->i_am_instructor){
            abort(404);
        }

        return view(theme('dashboard.courses.pricing'), compact('title', 'course'));
    }

    public function pricingSet(Request $request,  $course_id){

        if ($request->price_plan == 'paid'){
            $rules = [
                'price' => 'required|numeric',
            ];
            if ($request->sale_price){
                $rules['sale_price'] = 'numeric';
            }
            $this->validate($request, $rules);
        }

        $course = Course::find($course_id);
        if ( ! $course || ! $course->i_am_instructor){
            abort(404);
        }

        $data = [
            'price_plan'        => $request->price_plan,
            'price'             => clean_html($request->price),
            'sale_price'        => clean_html($request->sale_price),
            'require_login'     => $request->require_login,
            'require_enroll'    => $request->require_enroll,
        ];

        $course->update($data);

        return back();
    }

    public function drip($course_id){
        $title = __t('drip_content');
        $course = Course::find($course_id);
        if ( ! $course || ! $course->i_am_instructor){
            abort(404);
        }

        return view(theme('dashboard.courses.drip'), compact('title', 'course'));
    }
    public function dripPost(Request $request, $course_id){

        $sections = $request->section;
        foreach ($sections as $sectionId => $section){
            Section::whereId($sectionId)->update(array_except($section, 'content'));

            $contents = array_get($section, 'content');
            foreach ($contents as $contentId => $content){
                Content::whereId($contentId)->update(array_except($content, 'content'));
            }
        }

        return back()->with('success', __t('drip_preference_saved'));
    }



    public function publish($course_id){
        $title = __t('publish_course');
        $course = Course::find($course_id);
        if ( ! $course || ! $course->i_am_instructor){
            abort(404);
        }

        return view(theme('dashboard.courses.publish'), compact('title', 'course'));
    }

    public function publishPost(Request $request, $course_id){
        $course = Course::find($course_id);
        if ( ! $course || ! $course->i_am_instructor){
            abort(404);
        }
        if ($request->publish_btn == 'publish'){
            if (get_option("lms_settings.instructor_can_publish_course")){
                $course->status = 1;
            }else{
                $course->status = 2;
            }
        }elseif ($request->publish_btn == 'unpublish'){
            $course->status = 4;
        }

        $course->save();

        return back();
    }


    /**
     * Course Free Enroll
     */

    public function freeEnroll(Request $request){
        $course_id = $request->course_id;

        if ( ! Auth::check()){
            return redirect(route('login'));
        }

        $user = Auth::user();
        $course = Course::find($course_id);

        $isEnrolled = $user->isEnrolled($course_id);

        if ( ! $isEnrolled){
            $carbon = Carbon::now()->toDateTimeString();
            $user->enrolls()->attach($course_id, ['status' => 'success', 'enrolled_at' => $carbon ]);
            $user->enroll_sync();
        }

        return redirect(route('course', $course->slug));
    }

    /**
     * Content Complete, such as Lecture
     * return to next after complete
     * stay current page if there is no next.
     */
    public function contentComplete($content_id){
        $content = Content::find($content_id);
        $user = Auth::user();

        complete_content($content, $user);

        $go_content = $content->next;
        if ( ! $go_content){
            $go_content = $content;
        }

        return redirect(route('single_'.$go_content->item_type, [$go_content->course->slug, $go_content->id ] ));
    }

    public function complete(Request $request, $course_id){
        $user = Auth::user();
        $user->complete_course($course_id);

        return back();
    }

    public function attachmentDownload($hash){
        $attachment = Attachment::whereHashId($hash)->first();
        if ( ! $attachment ||  ! $attachment->media){
            abort(404);
        }

        /**
         * If Assignment Submission Attachment, download it right now
         */
        if ($attachment->assignment_submission_id){
            if (Auth::check()){
                return $this->forceDownload($attachment->media);
            }
            abort(404);
        }

        $item = $attachment->belongs_item;

        if ($item && $item->item_type === 'lecture' && $item->is_preview){
            return $this->forceDownload($attachment->media);
        }

        if ( ! Auth::check()){
            abort(404);
        }
        $user = Auth::user();

        $course = $attachment->course;

        if ( ! $user->isEnrolled($course->id)){
            abort(404);
        }

        return $this->forceDownload($attachment->media);
    }

    public function forceDownload($media){
        $source = get_option('default_storage');
        $slug_ext = $media->slug_ext;

        if (substr($media->mime_type, 0, 5) == 'image') {
            $slug_ext = 'images/'.$slug_ext;
        }

        $path = '';
        if ($source == 'public'){
            $path = ROOT_PATH."/uploads/{$slug_ext}";
        }elseif ($source == 's3'){
            $path = \Illuminate\Support\Facades\Storage::disk('s3')->url("uploads/".$slug_ext);
        }

        return response()->download($path);
    }

    public function writeReview(Request $request, $id){
        if ($request->rating_value < 1){
            return back();
        }
        if ( ! $id){
            $id = $request->course_id;
        }

        $user = Auth::user();

        $data = [
            'user_id'       => $user->id,
            'course_id'     => $id,
            'review'        => clean_html($request->review),
            'rating'        => $request->rating_value,
            'status'        => 1,
        ];

        $review = has_review($user->id, $id);
        if ( ! $review){
            $review = Review::create($data);
        }
        $review->save_and_sync($data);

        return back();
    }

    /**
     * My Courses page from Dashboard
     */

    public function myCourses(){
        $title = __t('my_courses');
        return view(theme('dashboard.my_courses'), compact('title'));
    }

    public function myCoursesReviews(){
        $title = __t('my_courses_reviews');
        return view(theme('dashboard.my_courses_reviews'), compact('title'));
    }

    public function pdfDownload(Request $request)
    {


        //$whatIWant = strtok($slug, 'CR-');

        $progress = 100;
        //$progress = CourseProgress::where('id', $whatIWant)->first();

        // $course = Course::get()->first();
        $course = Course::find($request->course_id);
        //return view('pdf.certificate', compact('course', 'progress', 'serial_no'));

        $name = $request->name;
        $course_title = $course->title;
        $date_compl = $request->date_compl;

        $pdf = PDF::loadView('pdf.certificate', compact('name', 'course_title', 'date_compl'), [],
            [
                'title' => 'Certificate',
                'orientation' => 'L'
            ]);

        return $pdf->download('certificate.pdf');
        // return $pdf->stream('certificate.pdf');
    }
    public function acknowledgementDownload(Request $request)
    {

        //$course = Course::get()->first();
        //return view('pdf.certificate', compact('course', 'progress', 'serial_no'));

        $name = $request->name;
        $employee_id = $request->emp_id;
        $date_acknowledged = $request->date_ackn;

        $pdf = PDF::loadView('pdf.acknowledgement', compact('name', 'employee_id', 'date_acknowledged'), [],
            [
                'title' => 'Acknowledgment',
                'orientation' => 'P'
            ]);

        return $pdf->download('acknowledgement.pdf');
        // return $pdf->stream('certificate.pdf');
    }


}
