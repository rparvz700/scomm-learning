@props(['item'])
@php($s = $item['session'])
<span class="flex w-16 shrink-0 flex-col items-center leading-none">
    <span class="text-xs font-bold uppercase tracking-wide text-muted">{{ $s->starts_at->translatedFormat('M') }}</span>
    <span class="mt-1 text-4xl font-bold tabular-nums text-heading">{{ $s->starts_at->format('j') }}</span>
</span>
<span class="min-w-0 flex-1">
    <span class="block truncate text-lg font-bold text-heading">{{ $s->title }}</span>
    <span class="block truncate text-sm text-muted">{{ $s->starts_at->translatedFormat('D, g:i A') }}@if($s->location) · {{ $s->location }}@endif</span>
</span>
@if($item['mine'])<x-ui.badge variant="success">{{ __('ui.hm.youre_in') }}</x-ui.badge>@endif
