@props(['title', 'sub' => null, 'href' => null, 'link' => null])
<div class="mb-6 flex flex-wrap items-end justify-between gap-3">
    <div>
        <h2 class="text-3xl font-bold tracking-tight text-heading sm:text-4xl">{{ $title }}</h2>
        @if($sub)<p class="mt-1 text-base text-muted">{{ $sub }}</p>@endif
    </div>
    @if($href)<a href="{{ $href }}" class="text-sm font-bold text-link hover:underline">{{ $link }} <x-ui.icon name="angle-right" class="rtl:rotate-180" /></a>@endif
</div>
