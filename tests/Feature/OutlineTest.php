<?php

namespace Tests\Feature;

use App\Livewire\Studio\Outline;
use App\Models\Content;
use App\Models\Course;
use App\Models\Section;
use App\Models\User;
use App\Services\Courses\OutlineEditor;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class OutlineTest extends TestCase
{
    use RefreshDatabase;

    private function editor(?User $owner = null): array
    {
        $owner ??= User::factory()->instructor()->create();
        $course = Course::factory()->create(['user_id' => $owner->id]);
        $course->instructors()->syncWithoutDetaching([$owner->id => ['added_at' => now()]]);

        return [new OutlineEditor($course, $owner), $course, $owner];
    }

    public function test_sections_and_items_keep_a_clean_numbering(): void
    {
        [$editor, $course] = $this->editor();
        $a = $editor->addSection('Intro');
        $b = $editor->addSection('Practice');
        $editor->addItem($a->id, 'lecture', 'Welcome');
        $second = $editor->addItem($a->id, 'lecture', 'Basics');
        $editor->addItem($b->id, 'quiz', 'Check');

        $this->assertSame([1, 2, 3], Content::where('course_id', $course->id)->orderBy('sort_order')->pluck('sort_order')->all());
        $this->assertSame(2, $course->fresh()->total_lectures);

        $editor->moveItem($second->id, -1);
        $this->assertSame(['Basics', 'Welcome', 'Check'], Content::where('course_id', $course->id)->orderBy('sort_order')->pluck('title')->all());

        $editor->moveSection($b->id, -1);
        $this->assertSame(['Check', 'Basics', 'Welcome'], Content::where('course_id', $course->id)->orderBy('sort_order')->pluck('title')->all());

        $editor->moveItemToSection($second->id, $b->id);
        $this->assertSame($b->id, $second->fresh()->section_id);

        $this->assertSame(1, $editor->deleteItems([$second->id]));
        $editor->deleteSection($a->id);
        $this->assertSame(1, Content::where('course_id', $course->id)->count());
    }

    public function test_it_never_touches_items_of_another_course(): void
    {
        [$editor] = $this->editor();
        [$otherEditor, $other] = $this->editor();
        $section = $otherEditor->addSection('Theirs');
        $item = $otherEditor->addItem($section->id, 'lecture', 'Secret');

        $this->assertSame(0, $editor->deleteItems([$item->id]));
        $this->expectException(ModelNotFoundException::class);
        $editor->renameItem($item->id, 'Hacked');
    }

    public function test_outline_from_text_previews_then_creates(): void
    {
        [$editor, $course] = $this->editor();
        $text = "# Getting started\nWelcome\n  How it works\nquiz: Check yourself\n\n# Next steps\n- First task\nassignment: Hand in";

        $plan = $editor->outlineFromText($text);
        $this->assertCount(2, $plan);
        $this->assertSame('Getting started', $plan[0]['section']);
        $this->assertSame([['type' => 'lecture', 'title' => 'Welcome'], ['type' => 'lecture', 'title' => 'How it works'], ['type' => 'quiz', 'title' => 'Check yourself']], $plan[0]['items']);
        $this->assertSame(0, Section::where('course_id', $course->id)->count());

        $editor->outlineFromText($text, true);
        $this->assertSame(2, Section::where('course_id', $course->id)->count());
        $this->assertSame(5, Content::where('course_id', $course->id)->count());
        $this->assertSame('assignment', Content::where('title', 'Hand in')->value('item_type'));
    }

    public function test_video_links_and_bulk_edits(): void
    {
        [$editor, $course] = $this->editor();
        $s = $editor->addSection('Videos');

        $result = $editor->addVideoLinks($s->id, ['https://www.youtube.com/watch?v=abc', 'https://vimeo.com/123', 'https://evil.example/x', 'javascript:alert(1)']);
        $this->assertSame(2, $result['created']);
        $this->assertCount(2, $result['skipped']);
        $this->assertSame('youtube', Content::where('title', 'Video 1')->first()->video_info('source'));

        $ids = Content::where('course_id', $course->id)->pluck('id')->all();
        $editor->setPreview($ids, true);
        $this->assertSame(2, Content::where('is_preview', true)->count());
        $editor->renameWithPattern($ids, 'Lesson {n}: {section}');
        $this->assertSame(['Lesson 1: Videos', 'Lesson 2: Videos'], Content::orderBy('sort_order')->pluck('title')->all());
    }

    public function test_livewire_outline_requires_course_access_and_autosaves(): void
    {
        [$editor, $course, $owner] = $this->editor();
        $section = $editor->addSection('Basics');

        $this->actingAs(User::factory()->instructor()->create());
        Livewire::test(Outline::class, ['courseId' => $course->id])->assertForbidden();

        $this->actingAs($owner);
        Livewire::test(Outline::class, ['courseId' => $course->id])
            ->assertSee('Basics')
            ->set("quick.{$section->id}", 'Welcome')
            ->call('addItem', $section->id)
            ->assertSee('Welcome')
            ->call('renameSection', $section->id, 'Foundations')
            ->assertSee('Foundations')
            ->set('pasteText', "# A\nOne")
            ->call('planText')
            ->assertSet('plan.0.section', 'A')
            ->call('applyPlan')
            ->assertSee('One');

        $this->assertSame('Foundations', $section->fresh()->section_name);
        $this->actingAs($owner)->get(route('studio.outline', $course->id))->assertOk()->assertSee(__('ui.outline.title'));
    }
}
