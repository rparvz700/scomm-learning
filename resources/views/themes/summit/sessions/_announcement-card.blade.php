{{-- One open session as a card. Needs $announcement, $session, $interest, $left. The cover is the first picture attached to the announcement, else a common placeholder. --}}
@php
    $en = app()->getLocale() === 'en';
    $letter = \App\Services\Training\AnnouncementLetter::build($announcement);
    $cover = $letter['cover'];
    $speaker = $letter['speakers']->first();
    $firstDay = $session->days->first();
    $time = $firstDay?->starts_at ? \Illuminate\Support\Carbon::parse($firstDay->starts_at)->format($en ? 'h:i A' : 'H:i').($firstDay->ends_at ? ' – '.\Illuminate\Support\Carbon::parse($firstDay->ends_at)->format($en ? 'h:i A' : 'H:i') : '') : null;
    $blurb = \Illuminate\Support\Str::limit(\App\Support\LightText::plain($letter['intro']), 110);
@endphp
<article class="motion-lift group flex flex-col overflow-hidden rounded-lg border border-line bg-surface">
    <a href="{{ route('sessions.announcement.show', $session->id) }}" class="relative block aspect-[16/7] overflow-hidden bg-surface-2" tabindex="-1" aria-hidden="true">
        @if($cover)
            <img src="{{ route('sessions.announcement.file', [$session->id, $cover->id]) }}" alt="" loading="lazy" decoding="async" class="size-full object-cover transition-transform duration-500 group-hover:scale-105">
        @else
            {{-- common placeholder: brand gradient with the session category --}}
            <div class="flex size-full flex-col items-center justify-center gap-1 bg-linear-to-br from-navy-800 to-blue-700 text-white">
                <x-ui.icon name="bullhorn" class="text-4xl opacity-90" />
                @if($session->focus)<span class="text-xs font-bold uppercase tracking-wider opacity-80">{{ $session->focus }}</span>@endif
            </div>
        @endif
        <span class="absolute start-3 top-3 rounded-sm bg-navy-950/80 px-2 py-0.5 text-xs font-bold text-white backdrop-blur-sm">{{ __('ui.sessions.mode_'.$session->mode) }}</span>
        @if($session->mandatory)<span class="absolute end-3 top-3 rounded-sm bg-danger px-2 py-0.5 text-xs font-bold text-white">{{ __('ui.catalogue.mandatory') }}</span>@endif
    </a>
    <div class="flex flex-1 flex-col gap-3 p-5">
        <h3 class="text-xl font-bold leading-snug text-heading"><a href="{{ route('sessions.announcement.show', $session->id) }}" class="link-grow">{{ $session->title }}</a></h3>
        @if($blurb)<p class="text-sm text-muted">{{ $blurb }}</p>@endif
        <ul class="space-y-1 text-sm text-ink">
            @if($session->starts_at)<li class="flex gap-2"><x-ui.icon name="calendar-alt" class="mt-0.5 text-muted" /><span>{{ $session->starts_at->translatedFormat('j M Y') }}@if($session->ends_at && ! $session->ends_at->isSameDay($session->starts_at)) – {{ $session->ends_at->translatedFormat('j M Y') }}@endif @if($time)<span class="text-muted">· {{ $time }}</span>@endif</span></li>@endif
            @if($session->location)<li class="flex gap-2"><x-ui.icon name="map-marker" class="mt-0.5 text-muted" /><span>{{ $session->location }}</span></li>@endif
            @if($speaker)<li class="flex gap-2"><x-ui.icon name="user-tie" class="mt-0.5 text-muted" /><span>{{ $speaker->name }}@if($speaker->designation || $speaker->institute)<span class="text-muted">, {{ collect([$speaker->designation, $speaker->institute])->filter()->implode(', ') }}</span>@endif @if($letter['speakers']->count() > 1)<span class="text-muted">+{{ $letter['speakers']->count() - 1 }}</span>@endif</span></li>@endif
        </ul>
        <p class="flex flex-wrap items-center gap-2 text-sm font-bold text-ink"><x-ui.icon name="clock" /> {{ __('ui.ann.closes_at', ['when' => $announcement->closes_at->translatedFormat('j M Y, H:i')]) }}
            @if($left !== null)<x-ui.badge :variant="$left === 0 ? 'warning' : 'success'">{{ trans_choice('ui.ann.seats_left', $left, ['count' => $left]) }}</x-ui.badge>@endif</p>
        {{-- the interest button lives on the details page only; the card shows where you stand and leads there --}}
        @php($state = $interest && $interest->status !== 'withdrawn' ? $interest->status : null)
        <div class="mt-auto flex flex-wrap items-center gap-3 pt-1">
            <x-ui.button :href="route('sessions.announcement.show', $session->id)" size="sm" variant="outline" icon="angle-right">{{ __('ui.ann.view_details') }}</x-ui.button>
            @if($state)<x-ui.badge :variant="['approved' => 'success', 'waitlisted' => 'warning', 'interested' => 'info', 'declined' => 'neutral'][$state] ?? 'neutral'" icon="check">{{ __('ui.ann.state_'.$state) }}</x-ui.badge>@endif
        </div>
    </div>
</article>
