@props(['date', 'row', 'first' => false])
<li @class(['pt-1' => $first])><a href="{{ route('sessions.show', $row['session']->id) }}" @class(['flex items-start gap-1.5 rounded-sm px-1.5 py-1 hover:underline', \App\Support\Focus::css($row['session']->focus), 'line-through opacity-60' => $row['session']->status === 'cancelled'])>
    <span class="shrink-0 font-bold">{{ \Illuminate\Support\Carbon::parse($date)->translatedFormat('j M') }}</span><span class="min-w-0 truncate">{{ $row['time'] ? $row['time'].' ' : '' }}{{ $row['session']->title }}</span></a></li>
