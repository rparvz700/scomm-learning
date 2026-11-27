@props(['icon' => 'inbox', 'title', 'text' => null])
<div {{ $attributes->class(['flex flex-col items-center gap-2 px-4 py-12 text-center']) }}>
    <x-ui.icon :name="$icon" class="text-4xl text-muted" />
    <h2 class="text-lg font-bold text-ink">{{ $title }}</h2>
    @if($text)<p class="max-w-md text-sm text-muted">{{ $text }}</p>@endif
    <div class="mt-2">{{ $slot }}</div>
</div>
