{{-- The letter body, from App\Services\Training\AnnouncementLetter. Needs $letter. Used by the announcement page and the preview. --}}
@php
    $session = $letter['session'];
    $bullet = '<span class="mt-2 size-1.5 shrink-0 rounded-full bg-accent"></span>';
    $heading = 'mb-2 flex items-center gap-2 border-s-4 border-accent ps-3 text-xl font-bold text-heading';
    $multi = $letter['speakers']->count() > 1;
@endphp
<p class="text-lg font-bold text-heading">{{ $letter['greeting'] }}</p>
@if($letter['intro_html'])<div class="leading-relaxed">{!! $letter['intro_html'] !!}</div>@endif

{{-- the cover and any other pictures --}}
@if($letter['images']->isNotEmpty())
    @php($ordered = $letter['images']->sortByDesc(fn ($f) => $f->id === $letter['cover']?->id)->values())
    <div class="grid gap-3 {{ $ordered->count() > 1 ? 'sm:grid-cols-2' : '' }}">
        @foreach($ordered as $image)
            <div class="overflow-hidden rounded-md border border-line bg-surface-2 {{ $loop->first && $ordered->count() > 1 ? 'sm:col-span-2' : '' }}">
                <img src="{{ route('sessions.announcement.file', [$session->id, $image->id]) }}" alt="{{ $image->name }}" loading="lazy" class="h-auto w-full object-contain">
            </div>
        @endforeach
    </div>
@endif

<section aria-labelledby="ann-details">
    <h2 id="ann-details" class="{{ $heading }}"><x-ui.icon name="calendar-alt" /> {{ __('ui.ann.event_details') }}</h2>
    <ul class="space-y-1.5 ps-1">
        @if($letter['speakers']->isNotEmpty())
            <li class="flex gap-2">{!! $bullet !!}<span><strong class="text-heading">{{ $multi ? __('ui.ann.speakers') : __('ui.ann.speaker') }}:</strong>
                @if($multi)<ul class="mt-1 space-y-2">@foreach($letter['speakers'] as $sp)<li><span class="font-bold">{{ $sp->name }}</span>@if($sp->designation || $sp->institute)<span class="text-muted">, {{ collect([$sp->designation, $sp->institute])->filter()->implode(', ') }}</span>@endif @if($sp->bio)<span class="block text-sm text-muted">{{ $sp->bio }}</span>@endif</li>@endforeach</ul>
                @else {{ \App\Services\Training\AnnouncementLetter::speakerLine($letter['speakers']->first()) }}@if($letter['speakers']->first()->bio)<span class="block text-sm text-muted">{{ $letter['speakers']->first()->bio }}</span>@endif @endif</span></li>
        @endif
        @if($letter['venue'])<li class="flex gap-2">{!! $bullet !!}<span><strong class="text-heading">{{ __('ui.ann.venue') }}:</strong> {{ $letter['venue'] }}@if($letter['venue_note'])<span class="block text-sm text-muted">{{ $letter['venue_note'] }}</span>@endif</span></li>@endif
        @if($letter['dates'])<li class="flex gap-2">{!! $bullet !!}<span><strong class="text-heading">{{ __('ui.ann.date') }}:</strong> {{ implode(' · ', $letter['dates']) }}</span></li>@endif
        @if($letter['times'])<li class="flex gap-2">{!! $bullet !!}<span><strong class="text-heading">{{ __('ui.ann.time') }}:</strong> {{ implode(' · ', $letter['times']) }}</span></li>@endif
        <li class="flex gap-2">{!! $bullet !!}<span><strong class="text-heading">{{ __('ui.ann.deadline') }}:</strong> <mark class="rounded-sm bg-highlight px-1.5 font-bold text-on-highlight">{{ $letter['deadline'] }}</mark></span></li>
        @if($letter['seats'] !== null)<li class="flex gap-2">{!! $bullet !!}<span><strong class="text-heading">{{ __('ui.ann.seats') }}:</strong> {{ $letter['seats'] }}</span></li>@endif
        @if($letter['nomination'])<li class="flex gap-2">{!! $bullet !!}<span><strong class="text-heading">{{ __('ui.ann.nomination_link') }}:</strong> <a href="{{ $letter['nomination']['url'] }}" target="_blank" rel="noopener noreferrer" class="break-all text-link underline">{{ $letter['nomination']['url'] }}</a></span></li>@endif
        @if($letter['contact'])<li class="flex gap-2">{!! $bullet !!}<span><strong class="text-heading">{{ __('ui.ann.contact') }}:</strong> {{ collect([$letter['contact']['name'] ?? null, $letter['contact']['phone'] ?? null])->filter()->implode(' · ') }}@if(! empty($letter['contact']['email'])) <a class="text-link underline" href="mailto:{{ $letter['contact']['email'] }}">{{ $letter['contact']['email'] }}</a>@endif</span></li>@endif
    </ul>
</section>

@if($letter['key_areas'])
    <section aria-labelledby="ann-areas">
        <h2 id="ann-areas" class="{{ $heading }}"><x-ui.icon name="list-ul" /> {{ __('ui.ann.key_areas') }}</h2>
        <ul class="space-y-1.5 ps-1">@foreach($letter['key_areas'] as $line)<li class="flex gap-2">{!! $bullet !!}<span>{!! \App\Support\LightText::html($line) !!}</span></li>@endforeach</ul>
    </section>
@endif

@if($letter['notes'])
    <section aria-labelledby="ann-notes">
        <h2 id="ann-notes" class="{{ $heading }}"><x-ui.icon name="exclamation-circle" /> {{ __('ui.ann.important_notes') }}</h2>
        <ul class="space-y-1.5 ps-1">@foreach($letter['notes'] as $line)<li class="flex gap-2">{!! $bullet !!}<span>{!! \App\Support\LightText::html($line) !!}</span></li>@endforeach</ul>
    </section>
@endif

<div class="space-y-1">
    <p class="font-bold text-heading">{!! $letter['closing_html'] !!}</p>
    <p class="pt-2 text-sm text-muted">{{ __('ui.ann.regards') }}<br><span class="font-bold text-ink">{{ $letter['signature'] }}</span></p>
</div>

@if($letter['documents']->isNotEmpty())
    <div class="space-y-1 border-t border-line pt-4">
        <h2 class="text-sm font-bold uppercase tracking-wide text-muted">{{ __('ui.ann.files') }}</h2>
        <ul class="space-y-1 text-sm">@foreach($letter['documents'] as $file)<li><a class="text-link hover:underline" href="{{ route('sessions.announcement.file', [$session->id, $file->id]) }}"><x-ui.icon name="paperclip" /> {{ $file->name }}</a> <span class="text-xs text-muted">({{ number_format($file->size / 1024, 0) }} KB)</span></li>@endforeach</ul>
    </div>
@endif
