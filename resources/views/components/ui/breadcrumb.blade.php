@props(['items' => []])
<nav aria-label="Breadcrumb" {{ $attributes->class(['text-xs text-muted']) }}>
    <ol class="flex flex-wrap items-center gap-1">
        @foreach($items as $label => $url)
            <li class="flex items-center gap-1">
                @if($url && ! $loop->last)<a href="{{ $url }}" class="text-link hover:underline">{{ $label }}</a><x-ui.icon name="angle-right" class="rtl:rotate-180" />
                @else<span aria-current="page">{{ $label }}</span>@endif
            </li>
        @endforeach
    </ol>
</nav>
