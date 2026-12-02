@props(['active' => 'list', 'query' => []])
<div class="flex gap-1 rounded-md border border-line p-1" role="group" aria-label="{{ __('ui.sessions.title') }}">
    @foreach(['list' => ['sessions.index', 'view_list', 'list'], 'calendar' => ['sessions.calendar', 'view_calendar', 'calendar-alt']] as $key => [$route, $label, $icon])
        <a href="{{ route($route, $query) }}" @class(['inline-flex items-center gap-1 rounded-sm px-3 py-1.5 text-sm font-bold', 'bg-brand text-on-brand' => $active === $key, 'text-ink hover:bg-surface-alt' => $active !== $key]) @if($active === $key) aria-current="true" @endif>
            <x-ui.icon :name="$icon" /> {{ __('ui.sessions.'.$label) }}
        </a>
    @endforeach
</div>
