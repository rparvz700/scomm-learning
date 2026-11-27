@props(['course', 'record' => null, 'mandatory' => false, 'level' => 2])
@php
    $percent = $record ? (int) $record->progress : null;
    $done = $record && $record->status === 'completed';
@endphp
<article {{ $attributes->class(['group relative flex flex-col overflow-hidden rounded-md border border-line bg-surface motion-lift']) }}>
    <a href="{{ route('course', $course->slug) }}" class="relative block aspect-video overflow-hidden bg-surface-2" tabindex="-1" aria-hidden="true">
        <x-ui.icon name="graduation-cap" class="absolute inset-0 flex items-center justify-center text-5xl text-muted/50" />
        @php($img = media_image_uri($course->media))
        <img src="{{ $img->image_sm }}" srcset="{{ $img->image_sm }} 280w, {{ $img->image_md }} 480w" sizes="(min-width: 1024px) 22vw, (min-width: 640px) 45vw, 92vw" width="480" height="270" alt="" loading="lazy" decoding="async" onerror="this.remove()" class="relative size-full object-cover transition-transform duration-200 group-hover:scale-[1.03]">
    </a>
    <x-ui.save-course :course="$course" />
    <div class="flex flex-1 flex-col gap-2 p-4">
        <div class="flex flex-wrap items-center gap-2">
            @if($mandatory)<x-ui.badge variant="mandatory">{{ __('ui.catalogue.mandatory') }}</x-ui.badge>@endif
            @if($done)<x-ui.badge variant="success" icon="check">{{ __('ui.status.completed') }}</x-ui.badge>@endif
        </div>
        <h{{ $level }} class="text-base leading-snug font-bold text-heading"><a href="{{ route('course', $course->slug) }}" class="link-grow">{{ $course->title }}</a></h{{ $level }}>
        <p class="text-xs text-muted">{{ __('ui.catalogue.by', ['name' => $course->author->name]) }}</p>
        @if($course->rating_count)<x-ui.rating :value="$course->rating_value" :count="$course->rating_count" />@endif
        <p class="mt-auto flex items-center gap-3 pt-2 text-xs text-muted">
            <span><x-ui.icon name="play-circle" /> {{ __('ui.catalogue.lectures', ['count' => $course->total_lectures]) }}</span>
            <span><x-ui.icon name="signal" /> {{ __('ui.levels.'.(int) $course->level) }}</span>
        </p>
        @if($percent !== null)
            <x-ui.progress :value="$percent" class="pt-1" />
        @endif
    </div>
</article>
