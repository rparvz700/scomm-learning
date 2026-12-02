@php
    $user = auth()->user();
    $links = [
        ['label' => __('ui.nav.browse'), 'href' => route('courses'), 'active' => request()->routeIs('courses', 'featured_courses', 'popular_courses', 'course', 'category_view', 'categories')],
        ['label' => __('ui.nav.my_learning'), 'href' => route('enrolled_courses'), 'active' => request()->routeIs('enrolled_courses', 'wishlist', 'my_quiz_attempts', 'paths.*')],
    ];
    // learner entries contributed by other learning modules (live sessions ...) sit between the learning paths and My learning
    $extra = $user ? app(\App\Modules\ModuleRegistry::class)->navigation($user) : [];
    array_splice($links, 1, 0, $extra);
    if ($user && \App\Support\Squiz::enabled()) {
        $links[] = ['label' => \App\Support\Squiz::label(), 'href' => \App\Support\Squiz::url(), 'active' => false, 'external' => true];
    }
    // staff tools: one Manage menu with a column per group the person has (see App\Support\Navigation)
    $manage = [];
    foreach ($user ? \App\Support\Navigation::groups($user) : [] as $group) {
        $manage[$group] = \App\Support\Navigation::panel($user, $group);
    }
@endphp
<header class="sticky top-0 z-30 bg-header text-white" x-data="{ menu: false }">
    <div class="container-page relative flex h-16 items-center gap-3">
        <button type="button" class="hdr-rest cursor-pointer rounded-sm p-2 text-2xl hover:bg-white/15 lg:hidden" x-on:click="menu = !menu" :aria-expanded="menu.toString()" aria-label="{{ __('ui.nav.menu') }}">
            <i class="la la-bars" aria-hidden="true"></i>
        </button>

        <a href="{{ route('home') }}" class="hdr-rest shrink-0" aria-label="{{ __('ui.app.name') }}">
            <img src="{{ asset('themes/summit/brand/logo-full-on-dark.svg') }}" alt="{{ __('ui.app.name') }}" class="brand-full h-8 w-auto">
            <img src="{{ asset('themes/summit/brand/logo-mark.svg') }}" alt="" aria-hidden="true" class="brand-mark h-8 w-8">
        </a>

        <nav class="hidden items-center gap-1 lg:flex" aria-label="Primary">
            @foreach($links as $link)
                <a href="{{ $link['href'] }}" @if($link['active']) aria-current="page" @endif @if(! empty($link['external'])) target="_blank" rel="noopener noreferrer" @endif
                   class="nav-link rounded-sm px-3 py-2 text-sm whitespace-nowrap hover:bg-white/15 @if($link['active']) bg-white/15 font-bold @endif">{{ $link['label'] }}</a>
            @endforeach
            @if($manage)@include('themes.summit.partials.manage-menu', ['groups' => $manage])@endif
        </nav>

        <div class="min-w-0 flex-1 max-sm:flex max-sm:justify-end">
            <livewire:shell.search />
        </div>

        <div class="hdr-rest flex items-center gap-1">
            @auth
                <livewire:shell.notifications />
            @endauth

            @include('themes.summit.partials.theme-toggle')
            <span class="hidden sm:block">@include('themes.summit.partials.language-switch')</span>

            @auth
                @include('themes.summit.partials.user-menu')
            @else
                <x-ui.button :href="route('login')" variant="accent" size="sm">{{ __('ui.auth.submit_login') }}</x-ui.button>
            @endauth
        </div>
    </div>

    {{-- mobile menu --}}
    <nav x-show="menu" x-cloak class="border-t border-white/15 px-4 pb-3 lg:hidden" aria-label="Mobile">
        @foreach($links as $link)
            <a href="{{ $link['href'] }}" @if(! empty($link['external'])) target="_blank" rel="noopener noreferrer" @endif class="block rounded-sm px-3 py-2.5 text-sm hover:bg-white/15 @if($link['active']) font-bold @endif">{{ $link['label'] }}</a>
        @endforeach
        @foreach($manage as $group => $items)
            <details class="mt-1"><summary class="cursor-pointer rounded-sm px-3 py-2.5 text-sm font-bold hover:bg-white/15">{{ __('ui.manage.title') }}: {{ __('ui.manage.group_'.$group) }}</summary>
                @foreach($items as $item)<a href="{{ $item['href'] }}" class="block rounded-sm py-2 ps-7 pe-3 text-sm hover:bg-white/15 @if($item['active']) font-bold @endif">{{ $item['label'] }}@if($item['count'] > 0) ({{ $item['count'] }})@endif</a>@endforeach
                <a href="{{ route('manage', $group) }}" class="block rounded-sm py-2 ps-7 pe-3 text-sm font-bold hover:bg-white/15">{{ __('ui.manage.see_all') }}</a>
            </details>
        @endforeach
        <div class="px-3 pt-2 sm:hidden">@include('themes.summit.partials.language-switch')</div>
    </nav>
</header>
<style>
/* on a phone the short logo leaves room for the search box and keeps the header inside the screen */
.brand-mark{display:none}
@media (max-width:639px){.brand-full{display:none}.brand-mark{display:block}}
</style>
