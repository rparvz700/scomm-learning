<?php

namespace App\Livewire\Studio;

use App\Models\Content;
use App\Models\Course;
use App\Models\Section;
use App\Services\Courses\OutlineEditor;
use App\Services\Courses\OutlineLocks;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Component;

/** Course outline editor: rename in place (autosave), add, reorder with buttons (keyboard friendly), bulk actions and text/link automations. */
class Outline extends Component
{
    use AuthorizesRequests;

    public int $courseId;

    /** @var array<int, string> new item title typed under each section */
    public array $quick = [];

    /** @var list<int> */
    public array $selected = [];

    public string $newSection = '';

    public string $pasteText = '';

    /** @var list<array{section: string, items: list<array{type: string, title: string}>}> */
    public array $plan = [];

    public string $links = '';

    public ?int $linkSection = null;

    public string $pattern = 'Lesson {n}';

    public ?int $editing = null;

    public string $editText = '';

    public string $editVideo = '';

    public bool $editPreview = false;

    public int $editTotal = 0;

    public int $editPass = 0;

    public ?string $savedAt = null;

    public ?string $notice = null;

    /** @var list<int> items this editor has locked */
    public array $held = [];

    public function mount(int $courseId): void
    {
        $this->courseId = $courseId;
        $this->course();
    }

    private function course(): Course
    {
        $course = Course::with('instructors')->findOrFail($this->courseId);
        $this->authorize('manage', $course);

        return $course;
    }

    private function editor(): OutlineEditor
    {
        return new OutlineEditor($this->course(), auth()->user());
    }

    private function locks(): OutlineLocks
    {
        return new OutlineLocks;
    }

    /** Stop an edit when a co-instructor holds the item. */
    private function guard(int $itemId): bool
    {
        $by = $this->locks()->blockedBy($itemId, auth()->user());
        if ($by !== null) {
            $this->notice = __('ui.outline.locked_by', ['name' => $by]);

            return false;
        }

        return true;
    }

    public function lock(int $itemId): void
    {
        $item = Content::where('course_id', $this->course()->id)->findOrFail($itemId);
        $by = $this->locks()->acquire($item, auth()->user());
        $this->notice = $by ? __('ui.outline.locked_by', ['name' => $by->name]) : null;
        if (! $by) {
            $this->held[] = $itemId;
            $this->held = array_values(array_unique($this->held));
        }
    }

    public function unlock(int $itemId): void
    {
        $this->locks()->release($itemId, auth()->user());
        $this->held = array_values(array_diff($this->held, [$itemId]));
    }

    /** Poll: keep my locks alive and show other people's. */
    public function keepAlive(): void
    {
        $this->locks()->renewMine($this->course()->id, auth()->user());
    }

    public function edit(int $id): void
    {
        $item = Content::where('course_id', $this->course()->id)->whereIn('item_type', ['lecture', 'assignment'])->findOrFail($id);
        $this->lock($id);
        if (! $this->guard($id)) {
            return;
        }
        $info = $item->video_info();
        $this->editing = $id;
        $this->editText = (string) $item->text;
        $this->editVideo = (string) ($info['source_youtube'] ?? $info['source_vimeo'] ?? $info['source_external_url'] ?? '');
        $this->editPreview = (bool) $item->is_preview;
        $this->editTotal = (int) $item->option('total_number', 0);
        $this->editPass = (int) $item->option('pass_number', 0);
    }

    public function saveEdit(): void
    {
        if ($this->editing === null || ! $this->guard($this->editing)) {
            return;
        }
        try {
            $kind = Content::where('course_id', $this->course()->id)->whereKey($this->editing)->value('item_type');
            $kind === 'assignment'
                ? $this->editor()->updateAssignment($this->editing, $this->editText, $this->editTotal, $this->editPass)
                : $this->editor()->updateLecture($this->editing, $this->editText, $this->editVideo, $this->editPreview);
        } catch (\InvalidArgumentException) {
            $this->notice = __('ui.outline.bad_video');

            return;
        }
        $this->unlock($this->editing);
        $this->editing = null;
        $this->saved();
    }

    public function closeEdit(): void
    {
        if ($this->editing !== null) {
            $this->unlock($this->editing);
        }
        $this->editing = null;
    }

    public function placeItem(int $id, int $sectionId, int $index): void
    {
        if ($this->guard($id)) {
            $this->editor()->placeItem($id, $sectionId, $index);
            $this->saved();
        }
    }

    private function saved(?string $notice = null): void
    {
        $this->savedAt = now()->format('H:i:s');
        $this->notice = $notice;
    }

    public function addSection(): void
    {
        if (trim($this->newSection) === '') {
            return;
        }
        $this->editor()->addSection($this->newSection);
        $this->newSection = '';
        $this->saved();
    }

    public function renameSection(int $id, string $title): void
    {
        $this->editor()->renameSection($id, $title);
        $this->saved();
    }

    public function deleteSection(int $id): void
    {
        $this->editor()->deleteSection($id);
        $this->saved();
    }

    public function moveSection(int $id, int $direction): void
    {
        $this->editor()->moveSection($id, $direction);
        $this->saved();
    }

    public function addItem(int $sectionId, string $type = 'lecture'): void
    {
        $type = in_array($type, ['lecture', 'quiz', 'assignment'], true) ? $type : 'lecture';
        $title = trim($this->quick[$sectionId] ?? '');
        if ($title === '') {
            $title = __('ui.outline.new_'.$type);   // a button press always adds something: rename it in the list afterwards
        }
        $this->editor()->addItem($sectionId, $type, $title);
        $this->quick[$sectionId] = '';
        $this->saved();
    }

    public function renameItem(int $id, string $title): void
    {
        if ($this->guard($id)) {
            $this->editor()->renameItem($id, $title);
            $this->saved();
        }
    }

    public function moveItem(int $id, int $direction): void
    {
        if ($this->guard($id)) {
            $this->editor()->moveItem($id, $direction);
            $this->saved();
        }
    }

    public function moveToSection(int $id, int $sectionId): void
    {
        if ($this->guard($id)) {
            $this->editor()->moveItemToSection($id, $sectionId);
            $this->saved();
        }
    }

    /** Delete one lesson (the screen asks first). Quiz attempts, assignment submissions and progress on it go with it. */
    public function deleteItem(int $id): void
    {
        if (! $this->guard($id)) {
            return;
        }
        $this->editor()->deleteItems([$id]);
        if ($this->editing === $id) {
            $this->editing = null;
        }
        $this->selected = array_values(array_filter($this->selected, fn ($s) => (int) $s !== $id));
        $this->saved(__('ui.outline.deleted_n', ['count' => 1]));
    }

    public function deleteSelected(): void
    {
        $free = array_values(array_filter(array_map('intval', $this->selected), fn ($id) => $this->guard($id)));
        $count = $this->editor()->deleteItems($free);
        $this->selected = [];
        $this->saved(__('ui.outline.deleted_n', ['count' => $count]));
    }

    public function previewSelected(bool $on): void
    {
        $this->editor()->setPreview(array_map('intval', $this->selected), $on);
        $this->saved();
    }

    public function renameSelected(): void
    {
        $count = $this->editor()->renameWithPattern(array_map('intval', $this->selected), $this->pattern);
        $this->saved(__('ui.outline.renamed_n', ['count' => $count]));
    }

    public function planText(): void
    {
        $this->plan = $this->editor()->outlineFromText($this->pasteText);
    }

    public function applyPlan(): void
    {
        $this->editor()->outlineFromText($this->pasteText, true);
        $this->plan = [];
        $this->pasteText = '';
        $this->saved(__('ui.outline.outline_created'));
    }

    public function addLinks(): void
    {
        abort_unless($this->linkSection !== null, 422);
        $result = $this->editor()->addVideoLinks($this->linkSection, preg_split('/\R/u', $this->links) ?: []);
        $this->links = '';
        $this->saved(__('ui.outline.links_created', ['count' => $result['created']]).($result['skipped'] ? ' '.__('ui.outline.links_skipped', ['list' => implode(', ', array_slice($result['skipped'], 0, 3))]) : ''));
    }

    public function render()
    {
        $course = $this->course();
        $sections = Section::where('course_id', $course->id)->orderBy('sort_order')->get();
        $items = Content::where('course_id', $course->id)->orderBy('sort_order')->get()->groupBy('section_id');

        $lockedBy = $this->locks()->heldByOthers($course->id, auth()->user());

        return view('livewire.studio.outline', compact('course', 'sections', 'items', 'lockedBy'));
    }
}
