<?php

namespace App\Services\Home;

use App\Models\User;
use Illuminate\Support\Str;

/**
 * The slides of the Home banner, made from what the page already knows: a welcome, this month's headline number, the next session, a
 * trending course, the latest story and one good review. No slide is ever empty; a slide without data is not made.
 */
class HomeBanner
{
    /**
     * @param  list<array{key: string, data: array<string, mixed>}>  $widgets
     * @param  array{streak: int, due: int}  $ribbon
     * @return list<array<string, mixed>>
     */
    public function slides(User $user, array $widgets, array $ribbon): array
    {
        $by = collect($widgets)->keyBy('key')->map(fn ($w) => $w['data']);
        $first = explode(' ', trim($user->name))[0];
        $hour = (int) now()->format('G');

        $bits = [];
        $ribbon['streak'] > 0 && $bits[] = trans_choice('ui.hm.ribbon_streak', $ribbon['streak'], ['count' => $ribbon['streak']]);
        $ribbon['due'] > 0 && $bits[] = trans_choice('ui.hm.ribbon_due', $ribbon['due'], ['count' => $ribbon['due']]);

        $slides = [[
            'key' => 'welcome', 'eyebrow' => now()->translatedFormat('l, j F'),
            'title' => __('ui.hm.'.($hour < 12 ? 'good_morning' : ($hour < 18 ? 'good_afternoon' : 'good_evening')), ['name' => $first]),
            'text' => $bits ? implode(' · ', $bits) : __('ui.hm.hero_sub'),
            'cta' => ['label' => __('ui.hm.go_my_learning'), 'href' => route('enrolled_courses')],
        ]];

        if ($session = ($by['sessions']['items'][0] ?? null)) {
            $s = $session['session'];
            $slides[] = [
                'key' => 'session', 'eyebrow' => __('ui.hm.b_session'), 'title' => $s->title,
                'text' => $s->starts_at->translatedFormat('l, j F · g:i A').($s->location ? ' · '.$s->location : ''),
                'cta' => ['label' => $session['link'] ? __('ui.hm.b_session_open') : __('ui.hm.b_session_cta'), 'href' => $session['link'] ? route('sessions.show', $s->id) : route('sessions.calendar')],
            ];
        }

        if ($pulse = ($by['pulse'] ?? null)) {
            $tiles = collect($pulse['tiles'])->keyBy('key');
            $done = (int) $tiles['completed']['value'];
            $slides[] = [
                'key' => 'pulse', 'eyebrow' => __('ui.hm.b_pulse'), 'title' => $done > 0 ? __('ui.hm.tile_completed') : __('ui.hm.pulse_brand'),
                'stat' => $done > 0 ? ['value' => $done, 'label' => __('ui.hm.tile_completed')] : null,
                'text' => __('ui.hm.pulse_sub_'.($pulse['scope'] === 'all' ? 'all' : 'company')),
                'cta' => ['label' => __('ui.hm.b_pulse_cta'), 'href' => '#pulse'],
            ];
        }

        if ($course = ($by['trending']['courses'][0] ?? null)) {
            $slides[] = [
                'key' => 'course', 'eyebrow' => __('ui.hm.trending_title'), 'title' => $course->title,
                'text' => __('ui.catalogue.by', ['name' => $course->author->name]).($course->rating_count ? ' · ★ '.number_format((float) $course->rating_value, 1) : ''),
                'image' => media_image_uri($course->media)->image_md ?? null,
                'cta' => ['label' => __('ui.hm.b_course_cta'), 'href' => route('course', $course->slug)],
            ];
        }

        if ($news = ($by['news']['posts'][0] ?? null)) {
            $slides[] = [
                'key' => 'news', 'eyebrow' => __('ui.hm.news_title'), 'title' => $news['post']->title, 'text' => $news['excerpt'],
                'cta' => ['label' => __('ui.hm.b_news_cta'), 'href' => $news['post']->url],
            ];
        }

        if ($quote = ($by['reviews']['items'][0] ?? null)) {
            $slides[] = [
                'key' => 'quote', 'eyebrow' => __('ui.hm.reviews_title'), 'title' => '“'.Str::limit($quote['text'], 140).'”', 'quote' => true,
                'text' => $quote['by'].' · '.$quote['course']->title, 'stars' => $quote['rating'],
                'cta' => ['label' => __('ui.hm.b_quote_cta'), 'href' => route('course', $quote['course']->slug)],
            ];
        }

        return array_slice($slides, 0, 5);
    }
}
