<?php

namespace Tests\Feature;

use App\Livewire\Studio\Outline;
use App\Models\Answer;
use App\Models\Complete;
use App\Models\Content;
use App\Models\Course;
use App\Models\Question;
use App\Models\User;
use App\Services\Courses\CourseInsights;
use App\Services\Courses\OutlineEditor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LectureEditAndInsightsTest extends TestCase
{
    use RefreshDatabase;

    private function owned(): array
    {
        $owner = User::factory()->instructor()->create();
        $course = Course::factory()->create(['user_id' => $owner->id]);
        $course->instructors()->syncWithoutDetaching([$owner->id => ['added_at' => now()]]);
        $editor = new OutlineEditor($course, $owner);
        $section = $editor->addSection('Basics');

        return [$course, $owner, $editor, $section];
    }

    public function test_a_lecture_can_be_edited_in_place_with_sanitised_text_and_checked_video_links(): void
    {
        [$course, $owner, $editor, $section] = $this->owned();
        $lecture = $editor->addItem($section->id, 'lecture', 'Intro');

        $editor->updateLecture($lecture->id, '<p>Hello</p><script>alert(1)</script>', 'https://www.youtube.com/watch?v=abc', true);
        $lecture->refresh();
        $this->assertStringNotContainsString('script', $lecture->text);
        $this->assertSame('youtube', $lecture->video_info('source'));
        $this->assertTrue((bool) $lecture->is_preview);

        $editor->updateLecture($lecture->id, 'x', 'https://cdn.example.com/clip.mp4', false);
        $this->assertSame('external_url', $lecture->fresh()->video_info('source'));

        $editor->updateLecture($lecture->id, 'x', '', false);
        $this->assertNull($lecture->fresh()->video_src);

        foreach (['http://evil.example/x.exe', 'javascript:alert(1)', 'https://example.com/page'] as $bad) {
            try {
                $editor->updateLecture($lecture->id, 'x', $bad, false);
                $this->fail("accepted $bad");
            } catch (\InvalidArgumentException) {
                $this->assertTrue(true);
            }
        }

        $quiz = $editor->addItem($section->id, 'quiz', 'Q');
        $this->expectException(\InvalidArgumentException::class);
        $editor->updateLecture($quiz->id, 'x', '', false);
    }

    public function test_livewire_edit_panel_saves_and_reports_bad_links(): void
    {
        [$course, $owner, $editor, $section] = $this->owned();
        $lecture = $editor->addItem($section->id, 'lecture', 'Intro');

        $this->actingAs($owner);
        Livewire::test(Outline::class, ['courseId' => $course->id])
            ->call('edit', $lecture->id)
            ->assertSet('editing', $lecture->id)
            ->set('editText', '<p>Body</p>')
            ->set('editVideo', 'nonsense')
            ->call('saveEdit')
            ->assertSee(__('ui.outline.bad_video'))
            ->set('editVideo', 'https://vimeo.com/123')
            ->call('saveEdit')
            ->assertSet('editing', null);

        $this->assertSame('vimeo', $lecture->fresh()->video_info('source'));
        $this->assertSame('<p>Body</p>', $lecture->fresh()->text);
    }

    public function test_insights_need_a_real_sample_and_flag_drop_offs_and_extreme_questions(): void
    {
        [$course, $owner, $editor, $section] = $this->owned();
        $one = $editor->addItem($section->id, 'lecture', 'Lesson one');
        $two = $editor->addItem($section->id, 'lecture', 'Lesson two');
        $quiz = $editor->addItem($section->id, 'quiz', 'Quiz');
        $question = Question::create(['quiz_id' => $quiz->id, 'title' => 'Easy one', 'type' => 'radio', 'sort_order' => 1]);

        $this->assertSame([], app(CourseInsights::class)->suggestions($course));

        foreach (range(1, 12) as $i) {
            $user = User::factory()->create();
            \DB::table('enrolls')->insert(['course_id' => $course->id, 'user_id' => $user->id, 'status' => 'success', 'enrolled_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
            Complete::create(['user_id' => $user->id, 'course_id' => $course->id, 'content_id' => $one->id, 'completed_at' => now()]);
            if ($i <= 3) {
                Complete::create(['user_id' => $user->id, 'course_id' => $course->id, 'content_id' => $two->id, 'completed_at' => now()]);
            }
            Answer::create(['quiz_id' => $quiz->id, 'question_id' => $question->id, 'user_id' => $user->id, 'is_correct' => true]);
        }

        $codes = collect(app(CourseInsights::class)->suggestions($course))->pluck('code')->all();
        $this->assertContains('drop_off', $codes);
        $this->assertContains('too_easy', $codes);
        $this->assertNotNull(Content::find($two->id));

        $this->actingAs($owner)->get(route('studio.course', $course->id))->assertOk()->assertSee(__('ui.studio.insights'));
    }
}
