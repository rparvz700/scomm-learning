<?php

namespace Tests\Feature;

use App\Livewire\Studio\Outline;
use App\Livewire\Studio\QuizBuilder;
use App\Models\Content;
use App\Models\Course;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\QuestionOption;
use App\Models\User;
use App\Services\Courses\OutlineEditor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class QuizBuilderTest extends TestCase
{
    use RefreshDatabase;

    private function quiz(): array
    {
        $owner = User::factory()->instructor()->create();
        $course = Course::factory()->create(['user_id' => $owner->id]);
        $course->instructors()->syncWithoutDetaching([$owner->id => ['added_at' => now()]]);
        $editor = new OutlineEditor($course, $owner);
        $section = $editor->addSection('Check');
        $quiz = $editor->addItem($section->id, 'quiz', 'Values quiz');
        $assignment = $editor->addItem($section->id, 'assignment', 'Essay');

        return [$owner, $course, $quiz, $assignment];
    }

    public function test_questions_are_validated_saved_ordered_and_deleted(): void
    {
        [$owner, $course, $quiz] = $this->quiz();
        $this->actingAs($owner)->get(route('studio.quiz', [$course->id, $quiz->id]))->assertOk()->assertSee('Values quiz');

        $c = Livewire::test(QuizBuilder::class, ['quizId' => $quiz->id])
            ->set('settings.time_limit', 15)->set('settings.passing_score', 70)->set('settings.max_attempts', 3)->set('settings.gradable', true)->set('settings.show_answers', 'after_finish')->call('saveSettings');
        $this->assertSame('after_finish', $quiz->fresh()->option('show_answers'));
        $c->set('settings.show_answers', 'bogus')->call('saveSettings');
        $this->assertSame('never', $quiz->fresh()->option('show_answers'));   // anything unknown falls back to never
        $c->set('settings.show_answers', 'after_pass_or_last')->call('saveSettings');
        $this->assertSame(15, (int) $quiz->fresh()->option('time_limit'));
        $this->assertSame(3, (int) $quiz->fresh()->option('max_attempts'));
        $this->assertTrue((bool) $quiz->fresh()->quiz_gradable);

        $c->call('newQuestion')->set('form.title', '')->call('saveQuestion')->assertHasErrors(['title']);
        $c->set('form.title', 'Which is right?')->set('form.options.0.title', 'A')->set('form.options.1.title', 'B')->call('markCorrect', 1)->call('saveQuestion')->assertHasNoErrors();

        $question = Question::firstOrFail();
        $this->assertSame(1, QuestionOption::where('question_id', $question->id)->where('is_correct', true)->count());
        $this->assertSame('B', QuestionOption::where('is_correct', true)->value('title'));
        $this->assertSame(1, QuestionBank::where('quiz_id', $quiz->id)->where('status', 1)->count());   // the attempt flow only draws from enabled banks

        $c->call('newQuestion')->set('form.title', 'No answer marked')->set('form.options.0.title', 'X')->set('form.options.1.title', 'Y')->set('form.options.0.correct', false)->set('form.options.1.correct', false)->call('saveQuestion')->assertHasErrors(['options']);
        $c->call('cancel')->call('newQuestion')->set('form.title', 'Explain')->set('form.type', 'textarea')->call('saveQuestion')->assertHasNoErrors();
        $this->assertSame(2, Question::count());

        $second = Question::where('title', 'Explain')->first();
        $c->call('move', $second->id, -1);
        $this->assertSame(['Explain', 'Which is right?'], Question::orderBy('sort_order')->pluck('title')->all());

        $c->call('edit', $question->id)->set('form.options.0.title', 'A changed')->call('saveQuestion');
        $this->assertSame('A changed', QuestionOption::where('question_id', $question->id)->orderBy('sort_order')->value('title'));
        $c->call('deleteQuestion', $question->id);
        $this->assertSame(0, QuestionOption::where('question_id', $question->id)->count());
    }

    public function test_only_the_course_team_can_open_the_quiz_builder(): void
    {
        [, $course, $quiz] = $this->quiz();

        $this->actingAs(User::factory()->instructor()->create())->get(route('studio.quiz', [$course->id, $quiz->id]))->assertForbidden();
        Livewire::test(QuizBuilder::class, ['quizId' => $quiz->id])->assertForbidden();
    }

    public function test_assignment_marks_are_edited_in_the_outline(): void
    {
        [$owner, $course, , $assignment] = $this->quiz();

        $this->actingAs($owner);
        Livewire::test(Outline::class, ['courseId' => $course->id])
            ->call('edit', $assignment->id)->set('editText', '<p>Write 500 words</p>')->set('editTotal', 20)->set('editPass', 50)->call('saveEdit')->assertSet('editing', null);

        $fresh = Content::find($assignment->id);
        $this->assertSame(20, (int) $fresh->option('total_number'));
        $this->assertSame(20, (int) $fresh->option('pass_number'));   // never above the total
        $this->assertSame('<p>Write 500 words</p>', $fresh->text);
    }
}
