<section aria-labelledby="h-board" x-data="{ tab: 'month' }" x-reveal class="h-full">
    @include('themes.summit.home._heading', ['title' => __('ui.hm.board_title'), 'sub' => __('ui.hm.board_sub')])
    <div class="rounded-lg border border-line bg-surface p-5 sm:p-7">
        <div class="mb-4 flex gap-1 rounded-md bg-surface-alt p-1 text-sm font-bold" role="tablist">
            @foreach(['month' => 'tab_month', 'all' => 'tab_all'] as $key => $label)
                <button type="button" role="tab" x-on:click="tab = '{{ $key }}'" :aria-selected="(tab === '{{ $key }}').toString()" :class="tab === '{{ $key }}' ? 'bg-brand text-on-brand' : 'text-muted hover:text-ink'" class="flex-1 cursor-pointer rounded-sm px-3 py-2">{{ __('ui.hm.'.$label) }}</button>
            @endforeach
        </div>
        @foreach(['month', 'all'] as $period)
            <div x-show="tab === '{{ $period }}'" @if($period !== 'month') x-cloak @endif>
                @if(! $d[$period])
                    <p class="py-8 text-center text-lg text-muted">{{ __('ui.hm.board_empty') }}</p>
                @else
                    <ol class="divide-y divide-line">
                        @foreach($d[$period] as $row)
                            <li @class(['flex items-center gap-4 py-3', 'rounded-md bg-surface-alt px-3' => $row['me']])>
                                <span class="w-8 text-center text-3xl font-bold tabular-nums {{ $row['rank'] === 1 ? 'text-brand' : 'text-muted' }}">{{ $row['rank'] }}</span>
                                <x-ui.avatar :name="$row['name']" />
                                <span class="min-w-0 flex-1"><span class="block truncate text-lg font-bold text-heading">{{ $row['name'] }}@if($row['me']) <span class="text-sm font-normal text-muted">· {{ __('ui.hm.you') }}</span>@endif</span><span class="block text-sm text-muted">{{ __('ui.ach_levels.'.$row['level']) }}</span></span>
                                <span class="text-2xl font-bold tabular-nums text-heading">{{ number_format($row['points']) }}<span class="ms-1 text-sm font-normal text-muted">{{ __('ui.hm.pts') }}</span></span>
                            </li>
                        @endforeach
                    </ol>
                @endif
                @if($d['me'] && $d['me'][$period])
                    <p class="mt-3 text-center text-base text-ink">{{ __('ui.hm.your_rank', ['rank' => $d['me'][$period]['rank']]) }} · {{ number_format($d['me'][$period]['points']) }} {{ __('ui.hm.pts') }}</p>
                @endif
            </div>
        @endforeach
        @if($d['eligible'])
            <div class="mt-5 border-t border-line pt-4 text-center">
                @if($d['joined'])
                    <form method="post" action="{{ route('leaderboard.leave') }}">@csrf<button class="cursor-pointer text-sm text-muted hover:underline">{{ __('ui.hm.board_leave') }}</button></form>
                @else
                    <form method="post" action="{{ route('leaderboard.join') }}" class="space-y-2">@csrf
                        <p class="text-sm text-muted">{{ __('ui.hm.board_optin') }}</p>
                        <x-ui.button type="submit" size="sm">{{ __('ui.hm.board_join') }}</x-ui.button>
                    </form>
                @endif
            </div>
        @endif
    </div>
</section>
