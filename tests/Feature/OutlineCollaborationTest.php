<?php

namespace Tests\Feature;

use App\Livewire\Studio\Outline;
use App\Models\Content;
use App\Models\Course;
use App\Models\User;
use App\Services\Courses\OutlineEditor;
use App\Services\Courses\OutlineLocks;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class OutlineCollaborationTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{0: Course, 1: User, 2: User, 3: Content, 4: int} */
    private function setUpTeam(): array
    {
        $a = User::factory()->instructor()->create(['name' => 'Anika']);
        $b = User::factory()->instructor()->create(['name' => 'Babul']);
        $course = Course::factory()->create(['user_id' => $a->id]);
        $course->instructors()->syncWithoutDetaching([$a->id => ['added_at' => now()], $b->id => ['added_at' => now()]]);
        $editor = new OutlineEditor($course, $a);
        $s1 = $editor->addSection('One');
        $s2 = $editor->addSection('Two');
        $item = $editor->addItem($s1->id, 'lecture', 'First');
        $editor->addItem($s1->id, 'lecture', 'Second');
        $editor->addItem($s2->id, 'lecture', 'Third');

        return [$course, $a, $b, $item, $s2->id];
    }

    public function test_drag_and_drop_places_an_item_at_a_position_in_another_section(): void
    {
        [$course, $a, , $item, $s2] = $this->setUpTeam();

        (new OutlineEditor($course, $a))->placeItem($item->id, $s2, 0);

        $this->assertSame(['Second', 'First', 'Third'], Content::where('course_id', $course->id)->orderBy('sort_order')->pluck('title')->all());
        $this->assertSame($s2, $item->fresh()->section_id);

        (new OutlineEditor($course, $a))->placeItem($item->id, $s2, 999999);
        $this->assertSame(['Second', 'Third', 'First'], Content::where('course_id', $course->id)->orderBy('sort_order')->pluck('title')->all());
    }

    public function test_a_second_editor_is_locked_out_until_the_lock_is_released_or_expires(): void
    {
        [, $a, $b, $item] = $this->setUpTeam();
        $locks = new OutlineLocks;

        $this->assertNull($locks->acquire($item, $a));
        $this->assertSame('Anika', $locks->acquire($item, $b)->name);
        $this->assertNull($locks->acquire($item, $a));   // renewing is fine
        $this->assertSame('Anika', $locks->blockedBy($item->id, $b));
        $this->assertNull($locks->blockedBy($item->id, $a));

        $locks->release($item->id, $b);                  // not mine: ignored
        $this->assertSame('Anika', $locks->blockedBy($item->id, $b));
        $locks->release($item->id, $a);
        $this->assertNull($locks->blockedBy($item->id, $b));

        $locks->acquire($item, $a);
        \DB::table('outline_locks')->update(['expires_at' => now()->subMinute()]);
        $this->assertNull($locks->blockedBy($item->id, $b));
        $this->assertNull($locks->acquire($item, $b));
    }

    public function test_livewire_blocks_edits_on_an_item_someone_else_is_editing(): void
    {
        [$course, $a, $b, $item] = $this->setUpTeam();

        $this->actingAs($a);
        Livewire::test(Outline::class, ['courseId' => $course->id])->call('lock', $item->id)->assertSet('held', [$item->id]);

        $this->actingAs($b);
        Livewire::test(Outline::class, ['courseId' => $course->id])
            ->assertSee('Anika')
            ->call('renameItem', $item->id, 'Hacked')
            ->assertSee(__('ui.outline.locked_by', ['name' => 'Anika']))
            ->call('moveItem', $item->id, 1)
            ->set('selected', [$item->id])
            ->call('deleteSelected')
            ->call('deleteItem', $item->id);   // the single delete button respects the lock too

        $this->assertSame('First', $item->fresh()->title);
        $this->assertNotNull(Content::find($item->id));
    }

    public function test_one_lesson_can_be_deleted_with_its_confirmation_and_buttons_have_loaders(): void
    {
        [$course, $a, $b, $item] = $this->setUpTeam();
        $this->actingAs($a);

        Livewire::test(Outline::class, ['courseId' => $course->id])
            ->assertSeeHtml('wire:confirm=')                   // the browser asks before anything is deleted
            ->assertSeeHtml('wire:target="deleteItem('.$item->id.')"')   // spinner on the delete button
            ->assertSeeHtml('wire:target="addItem(')
            ->set('selected', [$item->id])
            ->call('deleteItem', $item->id)
            ->assertSet('selected', [])
            ->assertSee(__('ui.outline.deleted_n', ['count' => 1]));

        $this->assertNull(Content::find($item->id));
    }

    public function test_the_add_buttons_work_without_typing_a_title(): void
    {
        [$course, $a, $b, $item] = $this->setUpTeam();
        $this->actingAs($a);
        $sectionId = $item->section_id;
        $before = Content::where('course_id', $course->id)->pluck('id')->all();

        Livewire::test(Outline::class, ['courseId' => $course->id])
            ->call('addItem', $sectionId)->call('addItem', $sectionId, 'quiz')->call('addItem', $sectionId, 'assignment')
            ->set('quick.'.$sectionId, 'Typed name')->call('addItem', $sectionId, 'quiz');

        $made = Content::where('course_id', $course->id)->whereNotIn('id', $before)->orderBy('id')->get(['item_type', 'title']);
        $this->assertSame([['lecture', 'New lecture'], ['quiz', 'New quiz'], ['assignment', 'New assignment'], ['quiz', 'Typed name']], $made->map(fn ($c) => [$c->item_type, $c->title])->all());
    }
}
