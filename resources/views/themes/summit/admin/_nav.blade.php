{{-- tabs of the admin pages, or (navGroup = lnd) of the content pages L&D manages: news, pages, media, categories, courses --}}
@php
    $group = $navGroup ?? 'admin';
    $links = \App\Support\Navigation::items(auth()->user(), $group);
    $group === 'lnd' && ($links = array_values(array_filter($links, fn ($i) => $i['section'] === 'content')));
@endphp
<nav class="mb-6 flex flex-wrap gap-1 border-b border-line" aria-label="{{ $group === 'lnd' ? __('ui.manage.group_lnd') : __('ui.nav.admin') }}">
    @foreach($links as $link)
        <a href="{{ $link['href'] }}" @if($link['active']) aria-current="page" @endif class="-mb-px flex items-center gap-1.5 border-b-2 px-3 py-2.5 text-sm font-bold {{ $link['active'] ? 'border-brand text-heading' : 'border-transparent text-muted hover:text-ink' }}"><x-ui.icon :name="$link['icon']" /> {{ $link['label'] }}</a>
    @endforeach
</nav>
