<?php

use App\Http\Controllers\Admin\OrganisationController;
use App\Http\Controllers\Admin\PeopleController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\SsoController;
use App\Http\Controllers\CareerController;
use App\Http\Controllers\CategoriesController;
use App\Http\Controllers\CertificateController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\CourseToolsController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DiscussionController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Instructor\AssignmentController;
use App\Http\Controllers\Instructor\CourseController as InstructorCourseController;
use App\Http\Controllers\Instructor\CurriculumController;
use App\Http\Controllers\Instructor\EnrollmentController;
use App\Http\Controllers\Instructor\QuizController as InstructorQuizController;
use App\Http\Controllers\Learning\CareerAdminController;
use App\Http\Controllers\Learning\LearningAdminController;
use App\Http\Controllers\Learning\PathController;
use App\Http\Controllers\ManageController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\MediaStreamController;
use App\Http\Controllers\NudgeController;
use App\Http\Controllers\PlayerController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\PreferencesController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QuizController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\Studio\ReviewController;
use App\Http\Controllers\Studio\StudioController;
use App\Http\Controllers\Training\AnnouncementController;
use App\Http\Controllers\Training\InterestController;
use App\Http\Controllers\Training\LegacyRedirectController;
use App\Http\Controllers\Training\ManagerMailController;
use App\Http\Controllers\Training\QuestionBankController;
use App\Http\Controllers\Training\ReportController as SessionReportController;
use App\Http\Controllers\Training\SessionAdminController;
use App\Http\Controllers\Training\SessionController;
use App\Http\Controllers\Training\SurveyController as SessionSurveyController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Authentication (standard Laravel session guard)
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('login', [LoginController::class, 'create'])->name('login');
    Route::post('login', [LoginController::class, 'store'])->middleware('throttle:20,1');

    Route::get('register', [RegisterController::class, 'create'])->name('register');
    Route::post('register', [RegisterController::class, 'store'])->middleware('throttle:10,1');

    Route::get('forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('forgot-password', [PasswordResetController::class, 'email'])->middleware('throttle:5,1')->name('password.email');
    Route::get('reset-password/{token}', [PasswordResetController::class, 'reset'])->name('password.reset');
    Route::post('reset-password', [PasswordResetController::class, 'update'])->name('password.update');
});

Route::post('logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

// Public certificate check (no sign-in): the code is printed on every certificate
Route::get('verify/{code}', [CertificateController::class, 'verify'])->where('code', '[A-Za-z0-9\-]{8,20}')->middleware('throttle:30,1')->name('certificate_verify');

// Single sign-on (off unless SSO_ENABLED=true)
Route::get('sso/redirect', [SsoController::class, 'redirect'])->middleware('throttle:20,1')->name('sso.redirect');
Route::get('sso/callback', [SsoController::class, 'callback'])->middleware('throttle:20,1')->name('sso.callback');

// Interface preferences
Route::post('preferences/locale', [PreferencesController::class, 'locale'])->name('preferences.locale');
Route::post('preferences/theme', [PreferencesController::class, 'theme'])->middleware('auth')->name('preferences.theme');

// Component gallery for designers and developers (summit theme only; must stay above the "{slug}" catch-all).
if (config('lms.theme') === 'summit') {
    Route::get('ui', fn () => view('themes.summit.ui'))->middleware(['auth', 'admin'])->name('ui');
}

/*
|--------------------------------------------------------------------------
| Signed-in area (everything except login / CMS pages needs an account)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'active', 'password.change'])->group(function () {

    Route::get('/', [HomeController::class, 'index'])->name('home');

    // Catalogue
    Route::get('courses', [HomeController::class, 'courses'])->name('courses');
    Route::get('featured-courses', [HomeController::class, 'courses'])->name('featured_courses');
    Route::get('popular-courses', [HomeController::class, 'courses'])->name('popular_courses');

    Route::get('topics', [CategoriesController::class, 'home'])->name('categories');
    Route::get('topics/{category_slug}', [CategoriesController::class, 'show'])->name('category_view');
    Route::post('get-topic-options', [CategoriesController::class, 'getTopicOptions'])->name('get_topic_options');

    // Learning
    Route::get('courses/{slug}', [CourseController::class, 'view'])->name('course');
    Route::get('courses/{slug}/lecture/{lecture_id}', [CourseController::class, 'lectureView'])->name('single_lecture');
    Route::get('courses/{slug}/assignment/{assignment_id}', [CourseController::class, 'assignmentView'])->name('single_assignment');
    Route::post('courses/{slug}/assignment/{assignment_id}', [CourseController::class, 'assignmentSubmitting']);
    Route::post('courses/{slug}/assignment/{assignment_id}/upload', [CourseController::class, 'assignmentUpload'])->name('assignment_upload');
    Route::get('courses/{slug}/quiz/{quiz_id}', [QuizController::class, 'quizView'])->name('single_quiz');

    Route::post('courses/enroll', [CourseController::class, 'enroll'])->name('course_enroll');
    Route::post('content_complete/{content_id}', [CourseController::class, 'contentComplete'])->name('content_complete');
    Route::post('courses-complete/{course_id}', [CourseController::class, 'complete'])->name('course_complete');
    Route::post('save-review/{course_id?}', [CourseController::class, 'writeReview'])->name('save_review');
    Route::get('attachment-view/{hash}', [CourseController::class, 'attachmentView'])->name('attachment_view');
    Route::get('media/{media}', [MediaStreamController::class, 'show'])->middleware('signed')->name('media_stream');
    Route::get('attachment-download/{hash}', [CourseController::class, 'attachmentDownload'])->name('attachment_download');

    // Player v2: resume position and personal notes
    Route::post('player/{content_id}/progress', [PlayerController::class, 'progress'])->name('player_progress');
    Route::post('player/{content_id}/notes', [PlayerController::class, 'storeNote'])->name('player_note_store');
    Route::delete('player/notes/{note_id}', [PlayerController::class, 'destroyNote'])->name('player_note_destroy');

    Route::get('transcript', [CertificateController::class, 'transcript'])->name('transcript');
    // Reviews and learning tools
    Route::delete('reviews/{review_id}', [CourseToolsController::class, 'deleteReview'])->name('review_delete');
    Route::post('reviews/{review_id}/reply', [CourseToolsController::class, 'replyReview'])->name('review_reply');
    Route::post('courses/{course_id}/announcements', [CourseToolsController::class, 'announce'])->name('announce');
    Route::delete('announcements/{id}', [CourseToolsController::class, 'deleteAnnouncement'])->name('announcement_delete');
    Route::post('courses/{course_id}/reminder', [CourseToolsController::class, 'saveReminder'])->name('reminder_save');
    Route::delete('courses/{course_id}/reminder', [CourseToolsController::class, 'deleteReminder'])->name('reminder_delete');
    Route::post('player/{content_id}/bookmark', [CourseToolsController::class, 'bookmark'])->name('player_bookmark');

    Route::get('certificate-download/{course_id}', [CertificateController::class, 'certificate'])->name('certificate_download');
    Route::get('acknowledgement-download/{attempt_id}', [CertificateController::class, 'acknowledgement'])->name('acknowledgement_download');

    Route::post('update-wishlist', [ProfileController::class, 'updateWishlist'])->name('update_wish_list');
    Route::get('profile/{id}', [ProfileController::class, 'profile'])->name('profile');
    Route::get('review/{id}', [ProfileController::class, 'review'])->name('review');

    Route::post('discussion/ask-question', [DiscussionController::class, 'askQuestion'])->name('ask_question');
    Route::post('discussion/reply/{id}', [DiscussionController::class, 'replyPost'])->name('discussion_reply_student');

    // Quizzes
    Route::post('quiz-start', [QuizController::class, 'start'])->name('start_quiz');
    Route::get('quiz/{id}', [QuizController::class, 'quizAttempting'])->name('quiz_attempt_url');
    Route::post('quiz/{id}', [QuizController::class, 'answerSubmit']);
    Route::get('quiz-timer/{id}', [QuizController::class, 'quizTimer'])->name('quiz_attempt_timer');

    /*
    |----------------------------------------------------------------------
    | Dashboard (students, instructors)
    |----------------------------------------------------------------------
    */
    Route::prefix('dashboard')->group(function () {
        // the old dashboard page is retired: its address still works, and leads to the new Home
        Route::get('/', fn () => redirect()->route('home'))->name('dashboard');

        Route::get('enrolled-courses', [DashboardController::class, 'enrolledCourses'])->name('enrolled_courses');
        Route::get('reviews-i-wrote', [DashboardController::class, 'myReviews'])->name('reviews_i_wrote');
        Route::get('wishlist', [DashboardController::class, 'wishlist'])->name('wishlist');
        Route::get('my-quiz-attempts', [QuizController::class, 'myQuizAttempts'])->name('my_quiz_attempts');

        Route::prefix('settings')->group(function () {
            Route::get('/', [DashboardController::class, 'profileSettings'])->name('profile_settings');
            Route::post('/', [DashboardController::class, 'profileSettingsPost']);
            Route::get('reset-password', [DashboardController::class, 'resetPassword'])->name('profile_reset_password');
            Route::post('reset-password', [DashboardController::class, 'resetPasswordPost'])->name('profile_reset_password_post');
        });

        Route::prefix('media')->group(function () {
            Route::post('upload', [MediaController::class, 'store'])->name('post_media_upload');
            Route::get('load_filemanager', [MediaController::class, 'loadFileManager'])->name('load_filemanager');
            Route::post('delete', [MediaController::class, 'delete'])->name('delete_media');
        });

        /*
        |------------------------------------------------------------------
        | Instructors (and admins) only. Every action also checks that the
        | course belongs to the signed-in instructor (CoursePolicy::manage).
        |------------------------------------------------------------------
        */
        Route::middleware('instructor')->group(function () {
            Route::post('update-section/{id}', [InstructorCourseController::class, 'updateSection'])->name('update_section');
            Route::post('delete-section', [InstructorCourseController::class, 'deleteSection'])->name('delete_section');

            Route::prefix('courses')->group(function () {
                Route::get('new', [InstructorCourseController::class, 'create'])->name('create_course');
                Route::post('new', [InstructorCourseController::class, 'store']);

                Route::get('{course_id}/information', [InstructorCourseController::class, 'information'])->name('edit_course_information');
                Route::post('{course_id}/information', [InstructorCourseController::class, 'informationPost']);

                Route::prefix('{course_id}/curriculum')->group(function () {
                    Route::get('/', [InstructorCourseController::class, 'curriculum'])->name('edit_course_curriculum');
                    Route::get('new-section', [InstructorCourseController::class, 'newSection'])->name('new_section');
                    Route::post('new-section', [InstructorCourseController::class, 'newSectionPost']);

                    Route::post('new-lecture', [InstructorCourseController::class, 'newLecture'])->name('new_lecture');
                    Route::post('update-lecture/{id}', [InstructorCourseController::class, 'updateLecture'])->name('update_lecture');

                    Route::post('new-assignment', [CurriculumController::class, 'newAssignment'])->name('new_assignment');
                    Route::post('update-assignment/{id}', [CurriculumController::class, 'updateAssignment'])->name('update_assignment');

                    Route::prefix('quiz')->group(function () {
                        Route::post('create', [InstructorQuizController::class, 'newQuiz'])->name('new_quiz');
                        Route::post('update/{id}', [InstructorQuizController::class, 'updateQuiz'])->name('update_quiz');
                        Route::post('{quiz_id}/create-question', [InstructorQuizController::class, 'createQuestion'])->name('create_question');
                        Route::post('{quiz_id}/create-question-bank', [InstructorQuizController::class, 'createQuestionBank'])->name('create_question_bank');
                    });
                });

                Route::post('quiz/edit-question', [InstructorQuizController::class, 'editQuestion'])->name('edit_question_form');
                Route::post('quiz/update-question', [InstructorQuizController::class, 'updateQuestion'])->name('edit_question');
                Route::post('load-quiz-questions', [InstructorQuizController::class, 'loadQuestions'])->name('load_questions');
                Route::post('load-question-bank', [InstructorQuizController::class, 'loadQuestionBanks'])->name('load_question_banks');
                Route::post('sort-questions', [InstructorQuizController::class, 'sortQuestions'])->name('sort_questions');
                Route::post('delete-question', [InstructorQuizController::class, 'deleteQuestion'])->name('delete_question');
                Route::post('delete-option', [InstructorQuizController::class, 'deleteOption'])->name('option_delete');

                Route::post('edit-item', [InstructorCourseController::class, 'editItem'])->name('edit_item_form');
                Route::post('delete-item', [InstructorCourseController::class, 'deleteItem'])->name('delete_item');
                Route::post('curriculum_sort', [CurriculumController::class, 'sort'])->name('curriculum_sort');
                Route::post('delete-attachment', [CurriculumController::class, 'deleteAttachment'])->name('delete_attachment_item');
                Route::post('load-section-items', [InstructorCourseController::class, 'loadContents'])->name('load_contents');

                Route::get('{course_id}/enrollment', [InstructorCourseController::class, 'enrollment'])->name('edit_course_enrollment');
                Route::post('{course_id}/enrollment', [InstructorCourseController::class, 'enrollmentPost']);
                Route::get('{course_id}/drip', [InstructorCourseController::class, 'drip'])->name('edit_course_drip');
                Route::post('{course_id}/drip', [InstructorCourseController::class, 'dripPost']);
                Route::get('{course_id}/publish', [InstructorCourseController::class, 'publish'])->name('publish_course');
                Route::post('{course_id}/publish', [InstructorCourseController::class, 'publishPost']);
            });

            Route::get('my-courses', [InstructorCourseController::class, 'myCourses'])->name('my_courses');
            Route::get('my-courses-reviews', [InstructorCourseController::class, 'myCoursesReviews'])->name('my_courses_reviews');

            Route::prefix('courses-has-quiz')->group(function () {
                Route::get('/', [InstructorQuizController::class, 'quizCourses'])->name('courses_has_quiz');
                Route::get('quizzes/{id}', [InstructorQuizController::class, 'quizzes'])->name('courses_quizzes');
                Route::get('attempts/{quiz_id}', [InstructorQuizController::class, 'attempts'])->name('quiz_attempts');
                Route::get('attempt/{attempt_id}', [InstructorQuizController::class, 'attemptDetail'])->name('attempt_detail');
                Route::post('attempt/{attempt_id}', [InstructorQuizController::class, 'attemptReview']);
            });

            Route::prefix('assignments')->group(function () {
                Route::get('/', [AssignmentController::class, 'index'])->name('courses_has_assignments');
                Route::get('course/{course_id}', [AssignmentController::class, 'assignmentsByCourse'])->name('courses_assignments');
                Route::get('submissions/{assignment_id}', [AssignmentController::class, 'submissions'])->name('assignment_submissions');
                Route::get('submission/{submission_id}', [AssignmentController::class, 'submission'])->name('assignment_submission');
                Route::post('submission/{submission_id}', [AssignmentController::class, 'evaluation']);
            });

            Route::prefix('discussions')->group(function () {
                Route::get('/', [DiscussionController::class, 'index'])->name('instructor_discussions');
                Route::get('reply/{id}', [DiscussionController::class, 'reply'])->name('discussion_reply');
                Route::post('reply/{id}', [DiscussionController::class, 'replyPost']);
            });
        });
    });
});

// Learning administration (L&D): assignments, compliance, team view. Permissions come from App\Support\Access.
Route::middleware(['auth', 'active', 'password.change'])->prefix('learning')->name('learning.')->group(function () {
    Route::middleware('can:assignments.manage')->group(function () {
        Route::get('assignments', [LearningAdminController::class, 'assignments'])->name('assignments');
        Route::post('assignments', [LearningAdminController::class, 'store'])->name('assignments.store');
        Route::post('assignments/import', [LearningAdminController::class, 'import'])->name('assignments.import');
        Route::delete('assignments/{assignment}', [LearningAdminController::class, 'destroy'])->name('assignments.destroy');
    });
    Route::middleware('can:reports.view')->group(function () {
        Route::get('compliance', [LearningAdminController::class, 'compliance'])->name('compliance');
        Route::get('team', [LearningAdminController::class, 'team'])->name('team');
    });
});

// Old training-survey URLs (kept for the transition after the cut-over; see docs/TRAINING_CUTOVER.md)
Route::middleware('auth')->group(function () {
    Route::redirect('surveys', '/sessions/surveys');
    Route::redirect('surveys/team/index', '/sessions/surveys');
    Route::redirect('my-attendances', '/sessions');
    Route::redirect('trainings', '/sessions');
    Route::redirect('trainings/create', '/sessions/create');
    Route::redirect('trainings/bulk-upload', '/sessions');
    Route::redirect('trainers', '/sessions/trainers');
    Route::redirect('kpis', '/sessions/questions');
    Route::redirect('survey_questions', '/sessions/questions');
    Route::redirect('hod-notifications', '/sessions/manager-mail');
    Route::redirect('hod-exclusions', '/sessions/manager-mail');
    Route::get('report/{name}', [LegacyRedirectController::class, 'report'])->where('name', 'submission|survey|training|learning-impact|department');
    Route::get('surveys/{id}/take', fn (int $id) => app(LegacyRedirectController::class)->session('sessions.survey', $id))->whereNumber('id');
    Route::get('surveys/team/{id}', fn (int $id) => app(LegacyRedirectController::class)->session('sessions.team_survey', $id))->whereNumber('id');
    Route::get('trainings/{id}', fn (int $id) => app(LegacyRedirectController::class)->session('sessions.show', $id))->whereNumber('id');
    Route::get('trainings/{id}/attendance', fn (int $id) => app(LegacyRedirectController::class)->session('sessions.attendance', $id))->whereNumber('id');
});

// Home leaderboard: a personal choice
Route::middleware(['auth', 'active', 'password.change'])->group(function () {
    Route::post('leaderboard/join', [HomeController::class, 'leaderboard'])->defaults('join', true)->name('leaderboard.join');
    Route::post('leaderboard/leave', [HomeController::class, 'leaderboard'])->defaults('join', false)->name('leaderboard.leave');
});

// Sign-in pop-ups: pending list and live check-in
Route::middleware(['auth', 'active', 'password.change'])->group(function () {
    Route::get('nudges', [NudgeController::class, 'index'])->name('nudges');
    Route::post('nudges/checkin/{id}', [NudgeController::class, 'checkIn'])->whereNumber('id')->middleware('throttle:30,1')->name('nudges.checkin');
});

// Manage: the landing page of each staff group (teach, lnd, admin); the menu itself is App\Support\Navigation
Route::get('manage/{group}', [ManageController::class, 'show'])->middleware(['auth', 'active', 'password.change'])->where('group', 'teach|lnd|admin')->name('manage');

// Live training sessions (learners see their own, L&D (sessions.manage) sees all)
Route::middleware(['auth', 'active', 'password.change'])->group(function () {
    Route::get('sessions', [SessionController::class, 'index'])->name('sessions.index');
    Route::get('sessions/calendar', [SessionController::class, 'calendar'])->name('sessions.calendar');

    // sessions announced to me: show interest; a line manager's team calendar
    Route::get('sessions/open', [InterestController::class, 'open'])->name('sessions.open');
    Route::get('sessions/team', [InterestController::class, 'team'])->name('sessions.team');
    Route::get('sessions/{id}/announcement', [InterestController::class, 'show'])->whereNumber('id')->name('sessions.announcement.show');
    Route::get('sessions/{id}/announcement/pdf', [InterestController::class, 'pdf'])->whereNumber('id')->name('sessions.announcement.pdf');
    Route::get('sessions/{id}/announcement/files/{fileId}', [InterestController::class, 'file'])->whereNumber(['id', 'fileId'])->name('sessions.announcement.file');
    Route::post('sessions/{id}/interest', [InterestController::class, 'store'])->whereNumber('id')->middleware('throttle:30,1')->name('sessions.interest.store');
    Route::delete('sessions/{id}/interest', [InterestController::class, 'withdraw'])->whereNumber('id')->name('sessions.interest.withdraw');

    // learning-impact surveys: participants and the managers of participants
    Route::get('sessions/surveys', [SessionSurveyController::class, 'index'])->name('sessions.surveys');
    Route::get('sessions/{id}/survey', [SessionSurveyController::class, 'take'])->whereNumber('id')->name('sessions.survey');
    Route::post('sessions/{id}/survey', [SessionSurveyController::class, 'submit'])->whereNumber('id')->middleware('throttle:30,1')->name('sessions.survey.submit');
    Route::get('sessions/{id}/team-survey', [SessionSurveyController::class, 'team'])->whereNumber('id')->name('sessions.team_survey');
    Route::post('sessions/{id}/team-survey', [SessionSurveyController::class, 'teamSubmit'])->whereNumber('id')->middleware('throttle:30,1')->name('sessions.team_survey.submit');
    Route::get('sessions/{id}', [SessionController::class, 'show'])->whereNumber('id')->name('sessions.show');
    Route::post('sessions/{id}/check-in', [SessionController::class, 'checkIn'])->whereNumber('id')->middleware('throttle:30,1')->name('sessions.check_in');

    // attendance: L&D or the trainer assigned to the session (checked inside the controller)
    Route::prefix('sessions/{id}/attendance')->whereNumber('id')->name('sessions.attendance')->group(function () {
        Route::get('/', [SessionAdminController::class, 'attendance']);
        Route::post('toggle', [SessionAdminController::class, 'toggleAttendance'])->name('.toggle');
        Route::post('day/{dayId}', [SessionAdminController::class, 'markDay'])->whereNumber('dayId')->name('.day');
        Route::post('pin', [SessionAdminController::class, 'pin'])->name('.pin');
        Route::get('export', [SessionAdminController::class, 'exportAttendance'])->name('.export');
    });

    Route::middleware('can:sessions.manage')->group(function () {
        Route::get('sessions/create', [SessionAdminController::class, 'create'])->name('sessions.create');
        Route::get('sessions/announcements', [AnnouncementController::class, 'index'])->name('sessions.announcements');
        Route::get('sessions/announce/reach', [AnnouncementController::class, 'reach'])->name('sessions.announce.reach');
        Route::get('sessions/{id}/announce', [AnnouncementController::class, 'edit'])->whereNumber('id')->name('sessions.announce');
        Route::post('sessions/{id}/announce', [AnnouncementController::class, 'save'])->whereNumber('id')->name('sessions.announce.save');
        Route::post('sessions/{id}/announce/cancel', [AnnouncementController::class, 'cancel'])->whereNumber('id')->name('sessions.announce.cancel');
        Route::get('sessions/{id}/interest', [AnnouncementController::class, 'interests'])->whereNumber('id')->name('sessions.interests');
        Route::post('sessions/{id}/interest/decide', [AnnouncementController::class, 'decide'])->whereNumber('id')->name('sessions.interests.decide');
        Route::post('sessions/{id}/interest/add', [AnnouncementController::class, 'add'])->whereNumber('id')->name('sessions.interests.add');
        Route::post('sessions/{id}/interest/pool', [AnnouncementController::class, 'fromPool'])->whereNumber('id')->name('sessions.interests.pool');
        Route::get('sessions/{id}/interest/export', [AnnouncementController::class, 'export'])->whereNumber('id')->name('sessions.interests.export');
        Route::post('sessions/bulk', [SessionAdminController::class, 'bulk'])->name('sessions.bulk');
        Route::post('sessions', [SessionAdminController::class, 'store'])->name('sessions.store');
        Route::get('sessions/manager-mail', [ManagerMailController::class, 'index'])->name('sessions.manager_mail');
        Route::post('sessions/manager-mail/compile', [ManagerMailController::class, 'compile'])->name('sessions.manager_mail.compile');
        Route::post('sessions/manager-mail/exclusions', [ManagerMailController::class, 'storeExclusion'])->name('sessions.manager_mail.exclusions.store');
        Route::post('sessions/manager-mail/exclusions/{id}/toggle', [ManagerMailController::class, 'toggleExclusion'])->whereNumber('id')->name('sessions.manager_mail.exclusions.toggle');
        Route::delete('sessions/manager-mail/exclusions/{id}', [ManagerMailController::class, 'destroyExclusion'])->whereNumber('id')->name('sessions.manager_mail.exclusions.destroy');
        Route::get('sessions/manager-mail/{id}', [ManagerMailController::class, 'show'])->whereNumber('id')->name('sessions.manager_mail.show');
        Route::post('sessions/manager-mail/{id}/send', [ManagerMailController::class, 'send'])->whereNumber('id')->name('sessions.manager_mail.send');
        Route::post('sessions/manager-mail/{id}/discard', [ManagerMailController::class, 'discard'])->whereNumber('id')->name('sessions.manager_mail.discard');
        Route::get('sessions/reports/{type?}', [SessionReportController::class, 'show'])->where('type', '[a-z]+')->name('sessions.reports');
        Route::get('sessions/questions', [QuestionBankController::class, 'index'])->name('sessions.questions');
        Route::get('sessions/questions/create', [QuestionBankController::class, 'createQuestion'])->name('sessions.questions.create');
        Route::get('sessions/questions/{id}/edit', [QuestionBankController::class, 'editQuestion'])->whereNumber('id')->name('sessions.questions.edit');
        Route::get('sessions/kpis', [QuestionBankController::class, 'kpiIndex'])->name('sessions.kpis');
        Route::get('sessions/kpis/create', [QuestionBankController::class, 'createKpi'])->name('sessions.kpis.create');
        Route::get('sessions/kpis/{id}/edit', [QuestionBankController::class, 'editKpi'])->whereNumber('id')->name('sessions.kpis.edit');
        Route::post('sessions/questions/kpis', [QuestionBankController::class, 'storeKpi'])->name('sessions.kpis.store');
        Route::put('sessions/questions/kpis/{id}', [QuestionBankController::class, 'updateKpi'])->whereNumber('id')->name('sessions.kpis.update');
        Route::delete('sessions/questions/kpis/{id}', [QuestionBankController::class, 'destroyKpi'])->whereNumber('id')->name('sessions.kpis.destroy');
        Route::post('sessions/questions', [QuestionBankController::class, 'storeQuestion'])->name('sessions.questions.store');
        Route::put('sessions/questions/{id}', [QuestionBankController::class, 'updateQuestion'])->whereNumber('id')->name('sessions.questions.update');
        Route::delete('sessions/questions/{id}', [QuestionBankController::class, 'destroyQuestion'])->whereNumber('id')->name('sessions.questions.destroy');
        Route::get('sessions/{id}/results', [SessionSurveyController::class, 'results'])->whereNumber('id')->name('sessions.results');
        Route::get('sessions/trainers', [SessionAdminController::class, 'trainerIndex'])->name('sessions.trainers');
        Route::post('sessions/trainers', [SessionAdminController::class, 'trainerStore'])->name('sessions.trainers.store');
        Route::get('sessions/trainers/{id}/edit', [SessionAdminController::class, 'trainerEdit'])->whereNumber('id')->name('sessions.trainers.edit');
        Route::post('sessions/trainers/{id}', [SessionAdminController::class, 'trainerUpdate'])->whereNumber('id')->name('sessions.trainers.update');
        Route::post('sessions/trainers/{id}/toggle', [SessionAdminController::class, 'trainerToggle'])->whereNumber('id')->name('sessions.trainers.toggle');
        Route::get('sessions/{id}/edit', [SessionAdminController::class, 'edit'])->whereNumber('id')->name('sessions.edit');
        Route::put('sessions/{id}', [SessionAdminController::class, 'update'])->whereNumber('id')->name('sessions.update');
        Route::delete('sessions/{id}', [SessionAdminController::class, 'destroy'])->whereNumber('id')->name('sessions.destroy');
        Route::get('sessions/{id}/participants', [SessionAdminController::class, 'participants'])->whereNumber('id')->name('sessions.participants');
        Route::post('sessions/{id}/participants/preview', [SessionAdminController::class, 'previewParticipants'])->whereNumber('id')->name('sessions.participants.preview');
        Route::post('sessions/{id}/participants', [SessionAdminController::class, 'addParticipants'])->whereNumber('id')->name('sessions.participants.add');
        Route::delete('sessions/{id}/participants/{userId}', [SessionAdminController::class, 'removeParticipant'])->whereNumber(['id', 'userId'])->name('sessions.participants.remove');
    });
});

// Career goal finder: a few questions, suggested learning paths, my goal
Route::middleware(['auth', 'active', 'password.change'])->prefix('career')->name('career.')->group(function () {
    Route::get('/', [CareerController::class, 'index'])->name('index');
    Route::get('step/{n}', [CareerController::class, 'step'])->whereNumber('n')->name('step');
    Route::post('step/{n}', [CareerController::class, 'saveStep'])->whereNumber('n')->middleware('throttle:60,1')->name('step.save');
    Route::get('result', [CareerController::class, 'result'])->name('result');
    Route::post('choose/{pathId}', [CareerController::class, 'choose'])->whereNumber('pathId')->name('choose');
    Route::post('save', [CareerController::class, 'save'])->name('save');
    Route::get('goal', [CareerController::class, 'goal'])->name('goal');
    Route::post('goal/share', [CareerController::class, 'share'])->name('share');
    Route::delete('goal', [CareerController::class, 'clear'])->name('clear');
});

// Learning paths: learners browse and join; L&D (courses.approve) builds them
Route::middleware(['auth', 'active', 'password.change'])->group(function () {
    Route::get('paths', [PathController::class, 'index'])->name('paths.index');
    Route::get('paths/{id}', [PathController::class, 'show'])->whereNumber('id')->name('paths.show');
    Route::post('paths/{id}/start', [PathController::class, 'start'])->whereNumber('id')->name('paths.start');

    Route::middleware('can:courses.approve')->prefix('learning/skills')->name('learning.skills')->group(function () {
        Route::get('/', [CareerAdminController::class, 'skills'])->name('');
        Route::post('/', [CareerAdminController::class, 'storeSkill'])->name('.store');
        Route::get('courses', [CareerAdminController::class, 'courseTags'])->name('.courses');
        Route::post('courses/suggest', [CareerAdminController::class, 'suggestCourseTags'])->name('.courses.suggest');
        Route::post('courses/{id}', [CareerAdminController::class, 'saveCourseTags'])->whereNumber('id')->name('.courses.save');
        Route::post('{id}', [CareerAdminController::class, 'updateSkill'])->whereNumber('id')->name('.update');
        Route::post('{id}/toggle', [CareerAdminController::class, 'toggleSkill'])->whereNumber('id')->name('.toggle');
        Route::post('{id}/move/{direction}', [CareerAdminController::class, 'moveSkill'])->whereNumber('id')->whereIn('direction', ['-1', '1'])->name('.move');
    });
    Route::get('learning/career-report', [CareerAdminController::class, 'report'])->middleware('can:reports.view')->name('learning.career_report');

    Route::middleware('can:courses.approve')->prefix('learning/paths')->name('learning.paths')->group(function () {
        Route::get('/', [PathController::class, 'manage'])->name('');
        Route::post('/', [PathController::class, 'store'])->name('.store');
        Route::get('{id}', [PathController::class, 'edit'])->name('.edit');
        Route::post('{id}', [PathController::class, 'update'])->name('.update');
        Route::delete('{id}', [PathController::class, 'destroy'])->name('.destroy');
        Route::post('{id}/courses', [PathController::class, 'addCourse'])->name('.add');
        Route::delete('{id}/courses/{stepId}', [PathController::class, 'removeCourse'])->name('.remove');
        Route::post('{id}/courses/{stepId}/move/{direction}', [PathController::class, 'moveCourse'])->whereIn('direction', ['-1', '1'])->name('.move');
    });
});

// Instructor studio: my courses, course hub, import/export, templates, versions
Route::middleware(['auth', 'active', 'password.change', 'instructor'])->prefix('studio')->name('studio.')->group(function () {
    Route::get('/', [StudioController::class, 'index'])->name('index');
    Route::get('import', [StudioController::class, 'importForm'])->name('import');
    Route::post('import', [StudioController::class, 'importPreview'])->name('import.preview');
    Route::post('image', [StudioController::class, 'uploadImage'])->name('image');
    Route::post('import/confirm', [StudioController::class, 'importConfirm'])->name('import.confirm');
    Route::post('update', [StudioController::class, 'updatePreview'])->name('update.preview');
    Route::post('update/confirm', [StudioController::class, 'updateConfirm'])->name('update.confirm');
    Route::post('templates/{template_id}/use', [StudioController::class, 'useTemplate'])->name('templates.use');
    Route::post('versions/{version_id}/restore', [StudioController::class, 'restoreVersion'])->name('versions.restore');
    Route::get('courses/{course_id}', [StudioController::class, 'show'])->name('course');
    Route::get('courses/{course_id}/quiz/{quiz_id}', [StudioController::class, 'quiz'])->name('quiz');
    Route::get('courses/{course_id}/outline', [StudioController::class, 'outline'])->name('outline');
    Route::get('courses/{course_id}/export', [StudioController::class, 'export'])->name('export');
    Route::post('courses/{course_id}/versions', [StudioController::class, 'saveVersion'])->name('versions.save');
    Route::post('courses/{course_id}/schedule', [StudioController::class, 'schedule'])->name('schedule');
    Route::post('courses/{course_id}/duplicate', [StudioController::class, 'duplicate'])->name('duplicate');
    Route::post('courses/{course_id}/template', [StudioController::class, 'saveTemplate'])->name('template.save');
});

// Publication review queue (L&D)
Route::middleware(['auth', 'active', 'password.change', 'can:courses.approve'])->prefix('learning/reviews')->name('learning.')->group(function () {
    Route::get('/', [ReviewController::class, 'index'])->name('reviews');
    Route::post('{course_id}/approve', [ReviewController::class, 'approve'])->name('reviews.approve');
    Route::post('{course_id}/reject', [ReviewController::class, 'reject'])->name('reviews.reject');
});

/*
|--------------------------------------------------------------------------
| Administration
|--------------------------------------------------------------------------
*/
// Self-enrolment requests for courses that need approval: decided by L&D (enrollments.approve) and admins
Route::middleware(['auth', 'active', 'password.change', 'can:enrollments.approve'])->prefix('dashboard')->group(function () {
    Route::get('enrollment-requests', [EnrollmentController::class, 'index'])->name('enrollment_requests');
    Route::post('enrollment-requests/{id}', [EnrollmentController::class, 'decide'])->name('enrollment_decide');
});

// The old admin addresses of the content screens keep working (bookmarks)
foreach (['cms' => 'cms', 'cms/page' => 'cms/page', 'media_manager' => 'media_manager', 'categories' => 'categories', 'courses' => 'courses'] as $old => $new) {
    Route::redirect('admin/'.$old, '/manage/content/'.$new, 301);
}

// Content (news, pages, media, categories, course catalogue): L&D administrators (content.manage) and admins
Route::prefix('manage/content')->middleware(['auth', 'active', 'password.change', 'can:content.manage'])->group(function () {
    Route::prefix('cms')->group(function () {
        Route::match(['get', 'post'], '/', [PostController::class, 'posts'])->name('posts');
        Route::get('post/create', [PostController::class, 'createPost'])->name('create_post');
        Route::post('post/create', [PostController::class, 'storePost']);
        Route::get('post/edit/{id}', [PostController::class, 'editPost'])->name('edit_post');
        Route::post('post/edit/{id}', [PostController::class, 'updatePost']);

        Route::match(['get', 'post'], 'page', [PostController::class, 'index'])->name('pages');
        Route::get('page/create', [PostController::class, 'create'])->name('create_page');
        Route::post('page/create', [PostController::class, 'store']);
        Route::get('page/edit/{id}', [PostController::class, 'edit'])->name('edit_page');
        Route::post('page/edit/{id}', [PostController::class, 'updatePage']);
    });

    Route::prefix('media_manager')->group(function () {
        Route::get('/', [MediaController::class, 'mediaManager'])->name('media_manager');
        Route::post('media-update', [MediaController::class, 'mediaManagerUpdate'])->name('media_update');
    });

    Route::prefix('categories')->group(function () {
        Route::get('/', [CategoriesController::class, 'index'])->name('category_index');
        Route::get('create', [CategoriesController::class, 'create'])->name('category_create');
        Route::post('create', [CategoriesController::class, 'store']);
        Route::get('edit/{id}', [CategoriesController::class, 'edit'])->name('category_edit');
        Route::post('edit/{id}', [CategoriesController::class, 'update']);
        Route::post('delete', [CategoriesController::class, 'destroy'])->name('delete_category');
    });

    Route::match(['get', 'post'], 'courses', [AdminController::class, 'adminCourses'])->name('admin_courses');
});

Route::prefix('admin')->middleware(['auth', 'active', 'password.change', 'admin'])->group(function () {
    Route::redirect('/', '/manage/admin')->name('admin');   // one admin home: the Manage > Admin landing

    Route::get('people', [PeopleController::class, 'index'])->name('people');
    Route::get('people/{user}', [PeopleController::class, 'edit'])->whereNumber('user')->name('people.edit');
    Route::post('people/{user}', [PeopleController::class, 'update'])->whereNumber('user')->name('people.update');
    Route::post('people/{user}/password', [PeopleController::class, 'resetPassword'])->whereNumber('user')->middleware('throttle:20,1')->name('people.password');

    Route::get('roles', [RoleController::class, 'index'])->name('roles.index');
    Route::post('roles/{role}', [RoleController::class, 'update'])->name('roles.update');
    Route::post('roles/{role}/reset', [RoleController::class, 'reset'])->name('roles.reset');

    Route::prefix('organisation')->name('org.')->group(function () {
        Route::get('/', [OrganisationController::class, 'index'])->name('index');
        Route::post('companies', [OrganisationController::class, 'storeCompany'])->name('companies.store');
        Route::post('departments', [OrganisationController::class, 'storeDepartment'])->name('departments.store');
        Route::delete('departments/{department}', [OrganisationController::class, 'destroyDepartment'])->name('departments.destroy');
        Route::post('designations', [OrganisationController::class, 'storeDesignation'])->name('designations.store');
        Route::delete('designations/{designation}', [OrganisationController::class, 'destroyDesignation'])->name('designations.destroy');
        Route::post('assign', [OrganisationController::class, 'assign'])->name('assign');
    });

    Route::prefix('settings')->group(function () {
        Route::get('general', [SettingsController::class, 'GeneralSettings'])->name('general_settings');
        Route::get('lms-settings', [SettingsController::class, 'LMSSettings'])->name('lms_settings');
        Route::post('save-settings', [SettingsController::class, 'update'])->name('save_settings');
    });

    Route::prefix('users')->group(function () {
        Route::match(['get', 'post'], '/', [AdminUserController::class, 'index'])->name('users');
        Route::get('create', [AdminUserController::class, 'create'])->name('add_user');
        Route::post('create', [AdminUserController::class, 'store']);
        Route::post('block-unblock', [AdminUserController::class, 'blockUnblock'])->name('user_block_unblock');
    });

    Route::prefix('account')->group(function () {
        Route::get('change-password', [AdminUserController::class, 'changePassword'])->name('change_password');
        Route::post('change-password', [AdminUserController::class, 'changePasswordPost']);
    });
});

/*
|--------------------------------------------------------------------------
| Public CMS pages (privacy policy, terms ...) - keep last, "{slug}" matches everything
|--------------------------------------------------------------------------
*/
Route::get('blog', [PostController::class, 'blog'])->name('blog');
Route::get('post/{id?}', [PostController::class, 'postProxy'])->name('post_proxy');
Route::get('{slug}', [PostController::class, 'postSingle'])->where('slug', '[A-Za-z0-9\-_]+')->name('post');
