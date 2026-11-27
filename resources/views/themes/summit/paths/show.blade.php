@extends('themes.summit.layouts.app')
@section('title', $path->title)
@section('content')
@php
    $nodes = [];
    foreach ($steps as $step) {
        $stepItem = $stepItems->get($step->learning_item_id);
        $course = $stepItem ? $courses->get($stepItem->source_id) : null;
        if (! $course) { continue; }
        $rec = $stepRecords->get($step->learning_item_id);
        $nodes[] = ['course' => $course, 'record' => $rec, 'done' => $rec?->status === 'completed'];
    }
    $total = count($nodes);
    $doneCount = collect($nodes)->where('done', true)->count();
    $currentAt = collect($nodes)->search(fn ($n) => ! $n['done']);
    $finished = $total > 0 && $doneCount === $total;
    $skills = $path->skillAreas ?? collect();
@endphp
<div class="container-page max-w-5xl space-y-8 py-6">
    <x-ui.breadcrumb :items="[__('ui.nav.my_learning') => route('enrolled_courses', ['tab' => 'paths']), $path->title => null]" />

    {{-- hero --}}
    <header class="pr-hero">
        <p class="pr-kicker"><x-ui.icon name="route" /> {{ __('ui.paths.title') }}</p>
        <h1>{{ $path->title }}</h1>
        @if($path->description)<p class="pr-desc">{{ $path->description }}</p>@endif
        <div class="pr-chips">
            <span><x-ui.icon name="book-open" /> {{ trans_choice('ui.paths.n_courses', $total, ['count' => $total]) }}</span>
            @if($path->estimated_hours)<span><x-ui.icon name="clock" /> {{ $path->estimated_hours }} h</span>@endif
            @foreach($skills as $skill)<span class="pr-soft">{{ $skill->name() }}</span>@endforeach
        </div>
        <div class="pr-cta">
            @if($record)
                <div class="pr-bar"><div class="pr-bar-top"><span>{{ __('ui.course.progress') }}</span><span>{{ $doneCount }}/{{ $total }}</span></div>
                    <div class="pr-bar-track"><div style="width:{{ (int) $record->progress }}%"></div></div></div>
            @else
                <form method="POST" action="{{ route('paths.start', $path->id) }}">@csrf<button type="submit" class="pr-join"><x-ui.icon name="flag-checkered" /> {{ __('ui.paths.join') }}</button></form>
            @endif
        </div>
    </header>

    {{-- the road --}}
    <div class="pr">
        <div class="pr-cap"><span class="pr-pill"><x-ui.icon name="play" /> {{ __('ui.paths.start_here') }}</span></div>
        <ol class="pr-list">
            @foreach($nodes as $i => $node)
                @php
                    $state = $node['done'] ? 'done' : ($i === $currentAt ? 'current' : 'next');
                    $course = $node['course'];
                    $img = media_image_uri($course->media);
                @endphp
                <li class="pr-item pr-{{ $i % 2 === 1 ? 'right' : 'left' }} pr-{{ $state }}">
                    @if($i < $total - 1)<span aria-hidden="true" class="pr-road"></span>@endif
                    <span class="pr-node">@if($state === 'done')<x-ui.icon name="check" />@else{{ $i + 1 }}@endif</span>
                    <article class="pr-card">
                        <a href="{{ route('course', $course->slug) }}" class="pr-cover" tabindex="-1" aria-hidden="true">
                            <x-ui.icon name="graduation-cap" class="pr-ph" />
                            <img src="{{ $img->image_md }}" alt="" loading="lazy" decoding="async" onerror="this.remove()">
                        </a>
                        <div class="pr-body">
                            <div class="pr-meta">
                                <span class="pr-step">{{ __('ui.paths.step_n', ['n' => $i + 1]) }}</span>
                                @if($state === 'done')<x-ui.badge variant="success" icon="check">{{ __('ui.status.completed') }}</x-ui.badge>@endif
                                @if($state === 'current')<x-ui.badge variant="info">{{ __('ui.paths.up_next') }}</x-ui.badge>@endif
                            </div>
                            <h2 class="pr-title"><a href="{{ route('course', $course->slug) }}">{{ $course->title }}</a></h2>
                            <p class="pr-sub"><x-ui.icon name="play-circle" /> {{ __('ui.catalogue.lectures', ['count' => $course->total_lectures]) }} · <x-ui.icon name="signal" /> {{ __('ui.levels.'.(int) $course->level) }}</p>
                            @if($node['record'] && ! $node['done'])<x-ui.progress :value="$node['record']->progress" />@endif
                        </div>
                    </article>
                </li>
            @endforeach
        </ol>
        <div class="pr-cap"><span class="pr-pill {{ $finished ? 'pr-won' : '' }}"><x-ui.icon name="flag-checkered" /> {{ $finished ? __('ui.paths.completed') : __('ui.paths.finish') }}</span></div>
    </div>
</div>
<style>
.pr-hero{position:relative;overflow:hidden;display:grid;gap:1rem;padding:2rem;border-radius:16px;color:var(--on-brand,#fff);background:linear-gradient(135deg,var(--sem-primary),var(--sem-primary-hover));box-shadow:0 12px 30px rgb(0 0 0/.15)}
.pr-hero::before,.pr-hero::after{content:"";position:absolute;border-radius:50%;background:rgb(255 255 255/.1);pointer-events:none}
.pr-hero::before{width:15rem;height:15rem;inset-inline-end:-3rem;top:-4rem}
.pr-hero::after{width:9rem;height:9rem;inset-inline-end:7rem;bottom:-4rem}
.pr-hero>*{position:relative}
.pr-hero h1{margin:0;max-width:40rem;font-size:clamp(1.8rem,4vw,2.6rem);line-height:1.15;font-weight:800;color:inherit}
.pr-kicker{margin:0;font-size:.75rem;font-weight:800;letter-spacing:.14em;text-transform:uppercase;opacity:.8}
.pr-desc{margin:0;max-width:40rem;opacity:.92}
.pr-chips{display:flex;flex-wrap:wrap;gap:.5rem;font-size:.85rem;font-weight:700}
.pr-chips span{padding:.3rem .8rem;border-radius:999px;background:rgb(255 255 255/.2)}
.pr-chips .pr-soft{background:rgb(255 255 255/.1);font-weight:600}
.pr-bar{width:100%;max-width:24rem}
.pr-bar-top{display:flex;justify-content:space-between;margin-bottom:.3rem;font-size:.8rem;font-weight:700}
.pr-bar-track{height:.7rem;border-radius:999px;background:rgb(255 255 255/.28);overflow:hidden}
.pr-bar-track div{height:100%;border-radius:999px;background:#fff;transition:width .6s}
.pr-join{display:inline-flex;align-items:center;gap:.5rem;padding:.7rem 1.4rem;border:0;border-radius:10px;background:#fff;color:#1f2933;font-weight:800;cursor:pointer;box-shadow:0 6px 16px rgb(0 0 0/.18);transition:transform .15s,box-shadow .15s}
.pr-join:hover{transform:translateY(-2px);box-shadow:0 10px 22px rgb(0 0 0/.22)}

.pr{--pr-line:#b9c2c9;--pr-ok:var(--success,#1a7f4b);position:relative}
.pr-cap{display:flex;justify-content:center;margin:.5rem 0 1.5rem}
.pr-cap:last-child{margin:1.5rem 0 0}
.pr-pill{display:inline-flex;align-items:center;gap:.5rem;padding:.4rem 1.1rem;border-radius:999px;border:2px dashed var(--pr-line);background:var(--surface);color:var(--muted);font-size:.8rem;font-weight:700;letter-spacing:.04em;text-transform:uppercase}
.pr-won{background:var(--pr-ok);border:2px solid var(--pr-ok);color:#fff;box-shadow:0 6px 16px rgb(0 0 0/.15)}
.pr-list{list-style:none;margin:0;padding:0}
.pr-item{position:relative;display:grid;grid-template-columns:3rem 1fr;column-gap:1rem;padding-bottom:2.25rem}
.pr-item:last-child{padding-bottom:0}
.pr-node{grid-column:1;grid-row:1;z-index:2;justify-self:center;display:flex;align-items:center;justify-content:center;width:3rem;height:3rem;border-radius:50%;font-weight:800;font-size:1.05rem;background:var(--surface-2);color:var(--muted);border:4px solid var(--surface);box-shadow:0 0 0 3px var(--pr-line)}
.pr-card{grid-column:2;grid-row:1;min-width:0;overflow:hidden;border:1px solid var(--line);border-radius:12px;background:var(--surface);transition:transform .2s,box-shadow .2s}
.pr-card:hover{transform:translateY(-4px);box-shadow:0 14px 30px rgb(0 0 0/.12)}
.pr-road{position:absolute;z-index:1;top:3rem;bottom:0;inset-inline-start:1.5rem;width:0;border-inline-start:4px dashed var(--pr-line);transform:translateX(-2px)}
.pr-done .pr-road{border-inline-start-style:solid;border-color:var(--pr-ok)}
.pr-done .pr-node{background:var(--pr-ok);color:#fff;box-shadow:0 0 0 3px var(--pr-ok),0 6px 14px rgb(0 0 0/.18)}
.pr-current .pr-node{background:var(--sem-primary);color:var(--on-brand,#fff);box-shadow:0 0 0 4px var(--sem-primary),0 0 0 10px color-mix(in srgb,var(--sem-primary) 25%,transparent);animation:pr-pulse 2s ease-in-out infinite}
.pr-current .pr-card{border-color:var(--sem-primary);box-shadow:0 10px 26px rgb(0 0 0/.12)}
.pr-next .pr-cover img{filter:grayscale(.5)}
.pr-cover{position:relative;display:block;aspect-ratio:16/6;background:var(--surface-2);overflow:hidden}
.pr-cover img{position:relative;width:100%;height:100%;object-fit:cover;transition:transform .3s}
.pr-card:hover .pr-cover img{transform:scale(1.05)}
.pr-ph{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;font-size:2.5rem;color:var(--muted);opacity:.4}
.pr-body{padding:1rem 1.1rem;display:grid;gap:.45rem}
.pr-meta{display:flex;flex-wrap:wrap;align-items:center;gap:.5rem}
.pr-step{font-size:.7rem;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:var(--muted)}
.pr-title{margin:0;font-size:1.1rem;line-height:1.3;font-weight:700;color:var(--heading)}
.pr-title a:hover{text-decoration:underline}
.pr-sub{margin:0;font-size:.78rem;color:var(--muted)}
@keyframes pr-pulse{50%{box-shadow:0 0 0 4px var(--sem-primary),0 0 0 14px color-mix(in srgb,var(--sem-primary) 10%,transparent)}}
@media (prefers-reduced-motion:reduce){.pr-current .pr-node{animation:none}.pr-card,.pr-join{transition:none}}
@media (min-width:768px){
 .pr-item{grid-template-columns:1fr 3.5rem 1fr;column-gap:1.5rem}
 .pr-node{grid-column:2;width:3.5rem;height:3.5rem}
 .pr-road{inset-inline-start:50%;top:3.5rem}
 .pr-left .pr-card{grid-column:1}
 .pr-right .pr-card{grid-column:3}
}
</style>
@endsection
