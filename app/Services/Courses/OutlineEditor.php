<?php

namespace App\Services\Courses;

use App\Models\Content;
use App\Models\Course;
use App\Models\Section;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Structure edits for the studio outline: sections and items, order, bulk changes and the "automations" that create
 * many items at once. Pure data logic (no HTTP, no policy: callers authorize the course). Every change renumbers the course
 * the same way the legacy curriculum sorter does (items numbered 1..n across the whole course) and refreshes its totals.
 */
class OutlineEditor
{
    public const TYPES = ['lecture', 'quiz', 'assignment'];

    public function __construct(private readonly Course $course, private readonly User $by) {}

    /* ------------------------------------------------------------ sections */

    public function addSection(string $title): Section
    {
        $section = Section::create(['course_id' => $this->course->id, 'section_name' => $this->clean($title), 'sort_order' => (int) Section::where('course_id', $this->course->id)->max('sort_order') + 1]);
        $this->refresh();

        return $section;
    }

    public function renameSection(int $sectionId, string $title): void
    {
        $this->section($sectionId)->update(['section_name' => $this->clean($title)]);
    }

    public function deleteSection(int $sectionId): void
    {
        $section = $this->section($sectionId);

        DB::transaction(function () use ($section) {
            Content::where('section_id', $section->id)->get()->each->deleteWithDependencies();
            $section->delete();
        });
        $this->refresh();
    }

    public function moveSection(int $sectionId, int $direction): void
    {
        $ids = Section::where('course_id', $this->course->id)->orderBy('sort_order')->orderBy('id')->pluck('id')->all();
        $this->swap($ids, $sectionId, $direction);
        foreach ($ids as $i => $id) {
            Section::whereKey($id)->update(['sort_order' => $i + 1]);
        }
        $this->refresh();
    }

    /* --------------------------------------------------------------- items */

    public function addItem(int $sectionId, string $type, string $title, ?array $video = null): Content
    {
        if (! in_array($type, self::TYPES, true)) {
            throw new InvalidArgumentException("Unknown item type [$type]");
        }
        $section = $this->section($sectionId);
        $title = $this->clean($title);

        $item = Content::create([
            'user_id' => $this->by->id,
            'course_id' => $this->course->id,
            'section_id' => $section->id,
            'title' => $title,
            'slug' => unique_slug($title ?: 'item', 'Content'),
            'item_type' => $type,
            'video_src' => $video ? json_encode($video) : null,
            'status' => 1,
            'sort_order' => 999999,
            'random_question' => true,
        ]);
        $this->refresh();

        return $item;
    }

    public function renameItem(int $itemId, string $title): void
    {
        $item = $this->item($itemId);
        $title = $this->clean($title);
        $item->update(['title' => $title, 'slug' => unique_slug($title ?: 'item', 'Content', $item->id)]);
    }

    /** Edit a lecture in place: text (sanitised), one video link and the free-preview flag. A blank link removes the video. */
    public function updateLecture(int $itemId, string $text, string $videoUrl, bool $preview): void
    {
        $item = $this->item($itemId);
        if ($item->item_type !== 'lecture') {
            throw new InvalidArgumentException('Only lectures can be edited here.');
        }

        $video = null;
        $videoUrl = trim($videoUrl);
        if ($videoUrl !== '') {
            $video = $this->videoFromUrl($videoUrl) ?? $this->directVideo($videoUrl);
            if (! $video) {
                throw new InvalidArgumentException('Unsupported video link.');
            }
        }

        $item->update(['text' => clean_html($text), 'video_src' => $video ? json_encode($video) : null, 'is_preview' => $preview]);
        $this->course->forceFill(['last_updated_at' => now()])->save();
    }

    /** Assignment instructions and marks (total, pass mark; pass can never exceed total). */
    public function updateAssignment(int $itemId, string $text, int $total, int $pass): void
    {
        $item = $this->item($itemId);
        if ($item->item_type !== 'assignment') {
            throw new InvalidArgumentException('Only assignments can be edited here.');
        }

        $options = (array) json_decode((string) $item->options, true);
        $options['total_number'] = max(0, $total);
        $options['pass_number'] = min(max(0, $pass), $options['total_number']);

        $item->update(['text' => clean_html($text), 'options' => json_encode($options)]);
    }

    /** @return array<string, string>|null a plain https link to a video file */
    private function directVideo(string $url): ?array
    {
        $parts = parse_url($url);

        return ($parts['scheme'] ?? '') === 'https' && preg_match('/\.(mp4|webm)$/i', $parts['path'] ?? '')
            ? ['source' => 'external_url', 'source_external_url' => $url]
            : null;
    }

    public function deleteItems(array $itemIds): int
    {
        $items = Content::where('course_id', $this->course->id)->whereIn('id', $itemIds)->get();
        $items->each->deleteWithDependencies();
        $this->refresh();

        return $items->count();
    }

    public function moveItem(int $itemId, int $direction): void
    {
        $item = $this->item($itemId);
        $ids = Content::where('section_id', $item->section_id)->orderBy('sort_order')->orderBy('id')->pluck('id')->all();
        $this->swap($ids, $item->id, $direction);

        // Re-use the section's existing sort numbers in the new order so other sections are untouched.
        $slots = Content::whereIn('id', $ids)->orderBy('sort_order')->pluck('sort_order')->all();
        foreach ($ids as $i => $id) {
            Content::whereKey($id)->update(['sort_order' => $slots[$i]]);
        }
        $this->refresh();
    }

    /** Drag and drop: put an item into a section at a position (0 = first). */
    public function placeItem(int $itemId, int $sectionId, int $index): void
    {
        $item = $this->item($itemId);
        $section = $this->section($sectionId);

        $ids = Content::where('section_id', $section->id)->where('id', '!=', $item->id)->orderBy('sort_order')->orderBy('id')->pluck('id')->all();
        array_splice($ids, max(0, min($index, count($ids))), 0, [$item->id]);

        $item->update(['section_id' => $section->id]);
        foreach ($ids as $i => $id) {
            Content::whereKey($id)->update(['sort_order' => $i + 1]);
        }
        $this->refresh();
    }

    public function moveItemToSection(int $itemId, int $sectionId): void
    {
        $item = $this->item($itemId);
        $section = $this->section($sectionId);
        $item->update(['section_id' => $section->id, 'sort_order' => 999999]);
        $this->refresh();
    }

    /** @param  list<int>  $itemIds */
    public function setPreview(array $itemIds, bool $preview): void
    {
        Content::where('course_id', $this->course->id)->whereIn('id', $itemIds)->where('item_type', 'lecture')->update(['is_preview' => $preview]);
    }

    /**
     * Rename many items: "Lesson {n}" (position in the selection), "{title}" (current title) and "{section}".
     *
     * @param  list<int>  $itemIds
     */
    public function renameWithPattern(array $itemIds, string $pattern): int
    {
        $items = Content::where('course_id', $this->course->id)->whereIn('id', $itemIds)->orderBy('sort_order')->get();
        $sections = Section::where('course_id', $this->course->id)->pluck('section_name', 'id');

        foreach ($items->values() as $n => $item) {
            $title = $this->clean(strtr($pattern, ['{n}' => (string) ($n + 1), '{title}' => (string) $item->title, '{section}' => (string) ($sections[$item->section_id] ?? '')]));
            $item->update(['title' => $title, 'slug' => unique_slug($title ?: 'item', 'Content', $item->id)]);
        }

        return $items->count();
    }

    /* ---------------------------------------------------------- automations */

    /**
     * Turn pasted text into an outline. "# Heading" (or an unindented line followed by indented lines) starts a section; other lines are
     * lessons; "quiz: Title" and "assignment: Title" set the type. Returns the plan; nothing is saved unless $apply.
     *
     * @return list<array{section: string, items: list<array{type: string, title: string}>}>
     */
    public function outlineFromText(string $text, bool $apply = false): array
    {
        $plan = [];
        $current = null;

        foreach (preg_split('/\R/u', $text) as $line) {
            if (trim($line) === '') {
                continue;
            }
            $indented = (bool) preg_match('/^(\t|\s{2,})\S/u', $line);
            $clean = trim(preg_replace('/^\s*(#{1,3}\s+|[-*\d.)]+\s+)/u', '', $line));

            if (preg_match('/^\s*#{1,3}\s+/u', $line) || (! $indented && $current === null)) {
                $plan[] = ['section' => Str::limit($clean, 191, ''), 'items' => []];
                $current = array_key_last($plan);

                continue;
            }

            $type = 'lecture';
            if (preg_match('/^(quiz|assignment)\s*:\s*(.+)$/iu', $clean, $m)) {
                [$type, $clean] = [strtolower($m[1]), trim($m[2])];
            }
            $plan[$current]['items'][] = ['type' => $type, 'title' => Str::limit($clean, 191, '')];
        }

        if ($apply) {
            DB::transaction(function () use ($plan) {
                foreach ($plan as $block) {
                    $section = $this->addSection($block['section']);
                    foreach ($block['items'] as $item) {
                        $this->addItem($section->id, $item['type'], $item['title']);
                    }
                }
            });
        }

        return $plan;
    }

    /**
     * One lecture per YouTube / Vimeo link. Unknown links are returned, not guessed.
     *
     * @param  list<string>  $urls
     * @return array{created: int, skipped: list<string>}
     */
    public function addVideoLinks(int $sectionId, array $urls): array
    {
        $created = 0;
        $skipped = [];

        foreach ($urls as $raw) {
            $url = trim($raw);
            if ($url === '') {
                continue;
            }
            $video = $this->videoFromUrl($url);
            if (! $video) {
                $skipped[] = $url;

                continue;
            }
            $this->addItem($sectionId, 'lecture', 'Video '.(++$created), $video);
        }

        return ['created' => $created, 'skipped' => $skipped];
    }

    /** @return array<string, string>|null */
    public function videoFromUrl(string $url): ?array
    {
        $parts = parse_url($url);
        $host = strtolower($parts['host'] ?? '');
        if (! in_array($parts['scheme'] ?? '', ['http', 'https'], true)) {
            return null;
        }
        if (preg_match('/(^|\.)(youtube\.com|youtu\.be)$/', $host)) {
            return ['source' => 'youtube', 'source_youtube' => $url];
        }
        if (preg_match('/(^|\.)vimeo\.com$/', $host)) {
            return ['source' => 'vimeo', 'source_vimeo' => $url];
        }

        return null;
    }

    /* ------------------------------------------------------------- helpers */

    /** Renumber sections 1..n and items 1..n across the course, then refresh the course totals. */
    public function refresh(): void
    {
        DB::transaction(function () {
            $order = 1;
            foreach (Section::where('course_id', $this->course->id)->orderBy('sort_order')->orderBy('id')->get() as $i => $section) {
                $section->update(['sort_order' => $i + 1]);
                foreach (Content::where('section_id', $section->id)->orderBy('sort_order')->orderBy('id')->get() as $item) {
                    $item->update(['sort_order' => $order++]);
                }
            }
        });
        $this->course->refresh()->sync_everything();
    }

    private function section(int $id): Section
    {
        return Section::where('course_id', $this->course->id)->findOrFail($id);
    }

    private function item(int $id): Content
    {
        return Content::where('course_id', $this->course->id)->findOrFail($id);
    }

    private function clean(string $title): string
    {
        return Str::limit(trim(strip_tags($title)), 191, '');
    }

    /** @param  array<int, int>  $ids */
    private function swap(array &$ids, int $id, int $direction): void
    {
        $i = array_search($id, $ids, true);
        $j = $i === false ? false : $i + ($direction < 0 ? -1 : 1);
        if ($i !== false && $j >= 0 && $j < count($ids)) {
            [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
        }
    }
}
