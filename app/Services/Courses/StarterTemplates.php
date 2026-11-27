<?php

namespace App\Services\Courses;

use App\Models\CourseTemplate;
use Illuminate\Support\Str;

/** The three starter shapes agreed for the studio: compliance, onboarding, soft skills. Idempotent. */
class StarterTemplates
{
    public function install(): int
    {
        $made = 0;

        foreach ($this->definitions() as $name => $def) {
            if (CourseTemplate::where('scope', 'global')->where('name', $name)->exists()) {
                continue;
            }
            CourseTemplate::create([
                'name' => $name,
                'description' => $def['description'],
                'scope' => 'global',
                'snapshot' => json_encode($this->document($name, $def), JSON_UNESCAPED_UNICODE),
            ]);
            $made++;
        }

        return $made;
    }

    /** @return array<string, array{description: string, sections: array<string, list<array{string, string}>>}> item = [type, title] */
    private function definitions(): array
    {
        return [
            'Compliance course' => ['description' => 'Introduction, policy content, a knowledge check and an acknowledgement. Assign it as mandatory with a due date.', 'sections' => [
                'Introduction' => [['lecture', 'Why this matters'], ['lecture', 'What you must do']],
                'The policy' => [['lecture', 'Key rules'], ['lecture', 'Real situations']],
                'Check and confirm' => [['quiz', 'Knowledge check'], ['assignment', 'Acknowledgement']],
            ]],
            'Onboarding programme' => ['description' => 'A week-by-week welcome for new joiners: who we are, how we work, tools and first tasks.', 'sections' => [
                'Welcome' => [['lecture', 'Message from the leadership'], ['lecture', 'Our values']],
                'How we work' => [['lecture', 'Teams and who to ask'], ['lecture', 'Tools and access']],
                'Your first month' => [['assignment', 'First tasks'], ['quiz', 'Onboarding quiz']],
            ]],
            'Soft skills workshop' => ['description' => 'A short skills course: concept, example, practice and reflection.', 'sections' => [
                'The idea' => [['lecture', 'The skill in one page'], ['lecture', 'A worked example']],
                'Practice' => [['assignment', 'Try it at work'], ['quiz', 'Quick quiz']],
                'Reflection' => [['lecture', 'What to keep doing']],
            ]],
        ];
    }

    /** @param  array{description: string, sections: array<string, list<array{string, string}>>}  $def */
    private function document(string $name, array $def): array
    {
        $sections = [];
        foreach ($def['sections'] as $title => $items) {
            $sections[] = [
                'uid' => (string) Str::uuid(),
                'title' => ['en' => $title],
                'drip' => null,
                'items' => array_map(fn ($i) => [
                    'uid' => (string) Str::uuid(),
                    'type' => $i[0],
                    'title' => ['en' => $i[1]],
                    'text_html' => ['en' => $i[0] === 'quiz' ? null : '<p>Write the content for this step.</p>'],
                    'preview' => false,
                    'settings' => ['options' => null, 'quiz_gradable' => $i[0] === 'quiz' ? true : null, 'random_question' => true],
                    'resources' => [],
                    ...($i[0] === 'quiz' ? ['question_banks' => []] : []),
                ], $items),
            ];
        }

        return [
            'format' => CourseSchema::FORMAT,
            'schema_version' => CourseSchema::VERSION,
            'course' => ['uid' => (string) Str::uuid(), 'title' => ['en' => $name], 'subtitle' => ['en' => $def['description']], 'description_html' => ['en' => '<p>'.e($def['description']).'</p>'], 'visibility' => ['companies' => ['all']]],
            'sections' => $sections,
            'assets' => [],
        ];
    }
}
