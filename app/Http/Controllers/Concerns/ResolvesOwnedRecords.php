<?php

namespace App\Http\Controllers\Concerns;

use App\Models\AssignmentSubmission;
use App\Models\Attempt;
use App\Models\Content;
use App\Models\Course;
use App\Models\Question;
use App\Models\Section;

/**
 * Load a record by id and make sure the signed in user may manage the course it belongs to.
 * Every instructor action that receives an id (url or ajax body) goes through one of these,
 * so an instructor can never touch another instructor's course by guessing ids.
 */
trait ResolvesOwnedRecords
{
    protected function manageableCourse(int|string|null $courseId): Course
    {
        $course = Course::with('instructors')->findOrFail($courseId);
        $this->authorize('manage', $course);

        return $course;
    }

    protected function manageableSection(int|string|null $sectionId): Section
    {
        $section = Section::findOrFail($sectionId);
        $this->manageableCourse($section->course_id);

        return $section;
    }

    protected function manageableContent(int|string|null $contentId, ?string $type = null): Content
    {
        $content = Content::when($type, fn ($q) => $q->where('item_type', $type))->findOrFail($contentId);
        $this->manageableCourse($content->course_id);

        return $content;
    }

    protected function manageableQuestion(int|string|null $questionId): Question
    {
        $question = Question::findOrFail($questionId);
        $this->manageableContent($question->quiz_id, 'quiz');

        return $question;
    }

    protected function manageableAttempt(int|string|null $attemptId): Attempt
    {
        $attempt = Attempt::findOrFail($attemptId);
        $this->manageableCourse($attempt->course_id);

        return $attempt;
    }

    protected function manageableSubmission(int|string|null $submissionId): AssignmentSubmission
    {
        $submission = AssignmentSubmission::findOrFail($submissionId);
        $this->manageableCourse($submission->course_id);

        return $submission;
    }
}
