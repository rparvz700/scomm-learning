@extends('themes.summit.layouts.app')
@section('title', __('ui.my.title'))
@section('content')
@php
    $groups = ['in_progress' => $records->where('status', 'in_progress'), 'not_started' => $records->where('status', 'not_started'), 'completed' => $records->where('status', 'completed')];
    $tab = in_array(request('tab'), ['overview', 'courses', 'paths', 'sessions', 'surveys', 'certificates', 'transcript', 'saved'], true) ? request('tab') : 'overview';
    $ov = $overview;
    $levelName = __('ui.ach_levels.'.$ov['level']['key']);
    $openSurveys = collect($surveyLists['participant'])->merge($surveyLists['team'])->filter(fn ($row) => $row['state'] === 'open')->count();
@endphp
<div class="container-page py-6">
    <div class="mb-4">
        <h1 class="text-3xl font-bold text-heading">{{ __('ui.my.title') }}</h1>
    </div>

    <x-ui.tabs default="{{ $tab }}"
        :tabs="['overview' => __('ui.ov.tab_overview'), 'courses' => __('ui.ov.tab_courses').' ('.$records->count().')', 'paths' => __('ui.paths.title').' ('.$pathData['paths']->count().')', 'sessions' => __('ui.sessions.title').' ('.($upcoming->count() + $past->count()).')', 'surveys' => __('ui.ov.tab_surveys').($openSurveys ? ' ('.$openSurveys.')' : ''), 'certificates' => __('ui.ov.tab_certificates').' ('.$certificates->count().')', 'transcript' => __('ui.my.transcript'), 'saved' => __('ui.my.wishlist').' ('.$saved->count().')']">

        {{-- ------------------------------------------------------------ overview --}}
        <x-ui.tab-panel name="overview" class="space-y-6 py-5">
            @if($ov['achievements'])
                <section class="rounded-md bg-header p-5 text-white" aria-label="{{ __('ui.ov.level') }}">
                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <p class="text-sm text-white/80">{{ __('ui.ov.greeting', ['name' => explode(' ', trim($auth_user->name))[0]]) }}</p>
                            <p class="text-2xl font-bold">{{ __('ui.ov.level') }}: {{ $levelName }}</p>
                        </div>
                        <p class="flex items-center gap-2 rounded-full bg-white/10 px-4 py-2 text-sm font-bold"><x-ui.icon name="fire" /> {{ trans_choice('ui.ov.streak_n', $ov['streak']['current'], ['count' => $ov['streak']['current']]) }}@if($ov['streak']['longest'] > $ov['streak']['current']) <span class="font-normal text-white/70">· {{ __('ui.ov.streak_best', ['count' => $ov['streak']['longest']]) }}</span>@endif</p>
                    </div>
                    <div class="mt-4">
                        <div class="h-2 overflow-hidden rounded-full bg-white/20" role="progressbar" aria-valuenow="{{ $ov['level']['percent'] }}" aria-valuemin="0" aria-valuemax="100" aria-label="{{ __('ui.ov.level') }}"><span class="block h-full rounded-full bg-white" style="width: {{ $ov['level']['percent'] }}%"></span></div>
                        <p class="mt-1 text-xs text-white/80">{{ __('ui.ov.points_n', ['points' => $ov['level']['points']]) }} · {{ $ov['level']['next_key'] ? __('ui.ov.to_next', ['n' => $ov['level']['next_at'] - $ov['level']['points'], 'level' => __('ui.ach_levels.'.$ov['level']['next_key'])]) : __('ui.ov.top_level') }}</p>
                    </div>
                </section>
            @endif

            <dl class="grid grid-cols-2 gap-3 md:grid-cols-5">
                @foreach([['in_progress', $ov['counts']['in_progress'], 'tab=courses'], ['completed', $ov['counts']['completed'], 'tab=courses'], ['certificates', $ov['counts']['certificates'], 'tab=certificates'], ['sessions', $ov['counts']['sessions_attended'], 'tab=sessions'], ['paths', $ov['counts']['paths_done'].'/'.$ov['counts']['paths_total'], 'tab=paths']] as [$key, $value, $q])
                    <a href="{{ route('enrolled_courses') }}?{{ $q }}" class="rounded-md border border-line bg-surface p-3 text-center hover:bg-surface-alt"><dd class="text-2xl font-bold text-heading">{{ $value }}</dd><dt class="text-xs text-muted">{{ __('ui.ov.stat_'.$key) }}</dt></a>
                @endforeach
            </dl>

            <div class="grid gap-4 lg:grid-cols-2">
                <x-ui.card class="space-y-3">
                    <h2 class="text-lg font-bold text-heading">{{ __('ui.ov.today') }}</h2>
                    @php($today = $ov['today'])
                    @if(! $today['sessions'] && ! $today['surveys'] && ! $today['due'])
                        <p class="text-sm text-muted">{{ __('ui.ov.nothing_today') }}</p>
                    @endif
                    @foreach($today['sessions'] as $row)
                        <div class="space-y-2 rounded-sm bg-surface-alt p-3">
                            <p class="text-sm font-bold text-heading"><x-ui.icon name="calendar-check" /> <a href="{{ route('sessions.show', $row['session']->id) }}" class="hover:underline">{{ $row['session']->title }}</a></p>
                            <p class="text-xs text-muted">{{ $row['time'] }}@if($row['session']->location) · {{ $row['session']->location }}@endif</p>
                            <form method="post" action="{{ route('sessions.check_in', $row['session']->id) }}" class="flex gap-2">
                                @csrf
                                <input name="pin" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required aria-label="PIN" class="h-9 w-32 rounded-sm border border-line bg-surface px-2 text-center font-bold tracking-widest text-ink">
                                <x-ui.button type="submit" size="sm">{{ __('ui.ov.check_in') }}</x-ui.button>
                            </form>
                            @error('pin')<p class="text-xs font-bold text-danger-text" role="alert">{{ $message }}</p>@enderror
                        </div>
                    @endforeach
                    @foreach($today['surveys'] as $row)
                        <p class="text-sm"><x-ui.icon name="clipboard-check" /> <a href="{{ route('sessions.survey', $row['session']->id) }}" class="font-bold text-link hover:underline">{{ $row['days_left'] > 0 ? __('ui.ov.survey_closes', ['title' => $row['session']->title, 'days' => $row['days_left']]) : __('ui.ov.survey_today', ['title' => $row['session']->title]) }}</a></p>
                    @endforeach
                    @foreach($today['due'] as $row)
                        <p class="flex items-center justify-between gap-2 text-sm"><a href="{{ $row['href'] }}" class="font-bold text-link hover:underline">{{ $row['title'] }}</a>
                            <x-ui.badge :variant="$row['overdue'] ? 'danger' : 'warning'">{{ $row['overdue'] ? __('ui.ov.overdue') : ($row['days_left'] === 0 ? __('ui.ov.due_today') : __('ui.ov.due_in', ['days' => $row['days_left']])) }}</x-ui.badge></p>
                    @endforeach
                </x-ui.card>

                <x-ui.card class="space-y-3">
                    <h2 class="text-lg font-bold text-heading">{{ __('ui.ov.next_up') }}</h2>
                    @if($ov['next']['resume'])
                        @php($r = $ov['next']['resume'])
                        <div class="space-y-2">
                            <p class="font-bold text-heading">{{ $r['title'] }}</p>
                            @if($r['lecture'])<p class="text-xs text-muted">{{ __('ui.ov.last_lecture', ['title' => $r['lecture']]) }}</p>@endif
                            <x-ui.progress :value="$r['percent']" :label="__('ui.ov.percent_done', ['percent' => $r['percent']])" />
                            <x-ui.button :href="$r['href']" size="sm" icon="play">{{ __('ui.ov.resume') }}</x-ui.button>
                        </div>
                    @else
                        <p class="text-sm text-muted">{{ __('ui.ov.no_next') }}</p>
                        <x-ui.button :href="route('courses')" size="sm" variant="outline">{{ __('ui.ov.browse') }}</x-ui.button>
                    @endif
                    @if($ov['next']['almost'])
                        <div class="space-y-1 border-t border-line pt-3">
                            <p class="text-xs font-bold uppercase text-muted">{{ __('ui.ov.almost') }}</p>
                            @foreach($ov['next']['almost'] as $a)
                                <p class="flex items-center justify-between gap-2 text-sm"><a href="{{ $a['href'] }}" class="text-link hover:underline">{{ $a['title'] }}</a><span class="text-xs text-muted">{{ __('ui.ov.percent_done', ['percent' => $a['percent']]) }}</span></p>
                            @endforeach
                        </div>
                    @endif
                </x-ui.card>
            </div>

            @include('themes.summit.career._card')
            <x-ui.card class="space-y-3">
                <div class="flex items-center justify-between gap-2"><h2 class="text-lg font-bold text-heading">{{ __('ui.ov.my_paths') }}</h2><a href="{{ route('enrolled_courses') }}?tab=paths" class="text-sm font-bold text-link hover:underline">{{ __('ui.ov.see_paths') }}</a></div>
                @forelse($ov['paths'] as $p)
                    <div><div class="flex items-center justify-between gap-2 text-sm"><a href="{{ route('paths.show', $p['id']) }}" class="font-bold text-link hover:underline">{{ $p['title'] }}</a><span class="text-xs text-muted">{{ __('ui.ov.of_steps', ['done' => $p['done'], 'total' => $p['steps']]) }}</span></div>
                        <x-ui.progress :value="$p['percent']" :show-value="false" :label="$p['title']" /></div>
                @empty
                    <p class="text-sm text-muted">{{ __('ui.ov.no_paths') }}</p>
                @endforelse
            </x-ui.card>

            @if($recommended->isNotEmpty())
                <section aria-labelledby="h-rec" class="space-y-3">
                    <div class="flex items-center justify-between gap-2"><h2 id="h-rec" class="text-lg font-bold text-heading">{{ __('ui.home.recommended') }}</h2><a href="{{ route('courses') }}" class="text-sm font-bold text-link hover:underline">{{ __('ui.home.see_all') }}</a></div>
                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        @foreach($recommended as $course)<x-ui.course-card :level="3" :course="$course" :mandatory="in_array($course->id, $mandatoryIds)" />@endforeach
                    </div>
                </section>
            @endif

            @if($ov['achievements'])
                <x-ui.card class="space-y-4" x-data="{ how: false }">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-lg font-bold text-heading">{{ __('ui.ov.achievements') }} <span class="text-sm font-normal text-muted">({{ collect($ov['badges'])->where('earned', true)->count() }}/{{ count($ov['badges']) }})</span></h2>
                        <button type="button" class="cursor-pointer text-sm font-bold text-link hover:underline" x-on:click="how = !how" :aria-expanded="how.toString()">{{ __('ui.ov.how_title') }}</button>
                    </div>
                    <div x-show="how" x-cloak class="space-y-1 rounded-sm bg-surface-alt p-3 text-sm text-ink">
                        <p>{{ __('ui.ov.how_text') }}</p>
                        <ul class="list-disc ps-5">@foreach(['course', 'path', 'session', 'survey', 'quiz', 'early', 'streak'] as $h)<li>{{ __('ui.ov.how_'.$h) }}</li>@endforeach</ul>
                        <p class="text-xs text-muted">{{ __('ui.ov.how_private') }}</p>
                    </div>
                    <ul class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach(collect($ov['badges'])->sortByDesc('earned') as $badge)
                            <li class="flex items-start gap-3 rounded-md border border-line p-3 {{ $badge['earned'] ? 'bg-surface' : 'bg-surface-alt opacity-80' }}">
                                <span class="relative flex size-10 shrink-0 items-center justify-center rounded-full text-xl {{ $badge['earned'] ? 'bg-brand text-on-brand' : 'bg-surface-2 text-muted' }} {{ $badge['new'] ? 'motion-safe:animate-pulse' : '' }}"><x-ui.icon :name="$badge['icon']" />@if($badge['earned'])<span class="sr-only">{{ __('ui.status.completed') }}</span><span aria-hidden="true" style="position:absolute;inset-inline-end:-.3rem;bottom:-.3rem;width:1.15rem;height:1.15rem;border-radius:50%;background:var(--success,#1a7f4b);color:#fff;border:2px solid var(--surface);display:flex;align-items:center;justify-content:center;font-size:.65rem;line-height:1"><i class="la la-check"></i></span>@endif</span>
                                <div class="min-w-0">
                                    <p class="text-sm font-bold text-heading">{{ __('ui.badges.'.$badge['key'].'.name') }} @if($badge['new'])<x-ui.badge variant="success">{{ __('ui.ov.badge_new') }}</x-ui.badge>@endif</p>
                                    <p class="text-xs text-muted">{{ __('ui.badges.'.$badge['key'].'.how') }}</p>
                                    @if($badge['earned'])
                                        <p class="text-xs text-success-text">{{ __('ui.ov.earned_on', ['date' => $badge['awarded_at']?->translatedFormat('j M Y')]) }}</p>
                                    @else
                                        <p class="text-xs text-muted">{{ __('ui.ov.progress_of', ['current' => $badge['current'], 'target' => $badge['target']]) }}</p>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </x-ui.card>
            @else
                <x-ui.alert type="info">{{ __('ui.ov.off') }}</x-ui.alert>
            @endif

            @php($max = max(1, max($ov['year'])))
            <x-ui.card class="space-y-3">
                <h2 class="text-lg font-bold text-heading">{{ __('ui.ov.this_year') }} <span class="text-sm font-normal text-muted">{{ __('ui.ov.per_month') }}</span></h2>
                <div class="flex h-28 items-end gap-1.5" role="img" aria-label="{{ __('ui.ov.per_month') }}: {{ array_sum($ov['year']) }}">
                    @foreach($ov['year'] as $m => $n)
                        <div class="flex flex-1 flex-col items-center justify-end gap-1"><span class="text-[11px] text-muted">{{ $n ?: '' }}</span><span class="block w-full rounded-t-sm bg-brand" style="height: {{ $n ? max(6, (int) round($n * 100 / $max)) : 0 }}%"></span><span class="text-[11px] text-muted">{{ \Illuminate\Support\Carbon::create(2000, $m, 1)->translatedFormat('M') }}</span></div>
                    @endforeach
                </div>
            </x-ui.card>
        </x-ui.tab-panel>

        {{-- ------------------------------------------------------------- courses --}}
        <x-ui.tab-panel name="courses" class="py-5">
            <div x-data="{ f: '{{ $groups['in_progress']->isNotEmpty() ? 'in_progress' : ($groups['not_started']->isNotEmpty() ? 'not_started' : 'completed') }}' }" class="space-y-4">
                <div class="flex flex-wrap gap-2" role="group" aria-label="{{ __('ui.ov.filter') }}">
                    @foreach($groups as $name => $items)
                        <button type="button" x-on:click="f = '{{ $name }}'" :aria-pressed="(f === '{{ $name }}').toString()" :class="f === '{{ $name }}' ? 'bg-brand text-on-brand' : 'border border-line text-ink hover:bg-surface-alt'" class="cursor-pointer rounded-full px-4 py-1.5 text-sm font-bold">{{ __('ui.my.'.$name) }} ({{ $items->count() }})</button>
                    @endforeach
                </div>
                @foreach($groups as $name => $items)
                    <div x-show="f === '{{ $name }}'" @if(! $loop->first) x-cloak @endif>
                        @if($items->isEmpty())
                            <x-ui.card><x-ui.empty-state icon="book-open" :title="__('ui.my.empty')"><x-ui.button :href="route('courses')" size="sm">{{ __('ui.my.browse') }}</x-ui.button></x-ui.empty-state></x-ui.card>
                        @else
                            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                                @foreach($items as $record)
                                    @continue(! $record->course)
                                    <div class="flex flex-col gap-2">
                                        <x-ui.course-card :course="$record->course" :record="$record" :mandatory="$record->item->mandatory" class="flex-1" />
                                        @if($name === 'completed')
                                            <p class="text-xs text-muted">{{ __('ui.my.completed_on', ['date' => $record->completed_at?->translatedFormat('j F Y')]) }}</p>
                                            <x-ui.button :href="route('certificate_download', $record->course->id)" size="sm" variant="outline" icon="certificate">{{ __('ui.my.certificate') }}</x-ui.button>
                                        @else
                                            <x-ui.button :href="route('course', $record->course->slug)" size="sm">{{ $name === 'in_progress' ? __('ui.my.resume') : __('ui.my.start') }}</x-ui.button>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </x-ui.tab-panel>

        {{-- --------------------------------------------------------------- paths --}}
        <x-ui.tab-panel name="paths" class="py-5">
            <p class="mb-4 text-sm text-muted">{{ __('ui.paths.intro') }}</p>
            @if($pathData['paths']->isEmpty())
                <x-ui.card><x-ui.empty-state icon="route" :title="__('ui.paths.none')" /></x-ui.card>
            @else
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach($pathData['paths'] as $path)
                        @php($record = $pathData['records']->get($pathData['items']->get($path->id)?->id))
                        <x-ui.card class="flex flex-col gap-2">
                            <h2 class="text-lg font-bold text-heading"><a href="{{ route('paths.show', $path->id) }}" class="hover:underline">{{ $path->title }}</a> <x-ui.badge variant="info">{{ $path->company === 'all' ? __('ui.paths.all_companies') : $path->company }}</x-ui.badge></h2>
                            <p class="flex-1 text-sm text-muted">{{ $path->description }}</p>
                            <p class="text-xs text-muted">{{ trans_choice('ui.paths.n_courses', $pathData['counts'][$path->id] ?? 0, ['count' => $pathData['counts'][$path->id] ?? 0]) }}</p>
                            @if($record)<x-ui.progress :value="$record->progress" />@else<div><x-ui.button :href="route('paths.show', $path->id)" size="sm" variant="outline">{{ __('ui.paths.join') }}</x-ui.button></div>@endif
                        </x-ui.card>
                    @endforeach
                </div>
            @endif
        </x-ui.tab-panel>

        {{-- ------------------------------------------------------------ sessions --}}
        <x-ui.tab-panel name="sessions" class="space-y-6 py-5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <p class="text-sm text-muted">{{ __('ui.sessions.intro') }}</p>
                <div class="flex gap-2"><x-ui.button :href="route('sessions.calendar')" variant="outline" size="sm" icon="calendar-alt">{{ __('ui.ov.calendar') }}</x-ui.button></div>
            </div>
            @foreach(['upcoming' => [$upcoming, 'no_upcoming'], 'past' => [$past, 'no_past']] as $key => [$list, $none])
                <section class="space-y-3">
                    <h2 class="text-lg font-bold text-heading">{{ __('ui.sessions.'.$key) }}</h2>
                    @if($list->isEmpty())
                        <x-ui.card><p class="text-sm text-muted">{{ __('ui.ov.'.$none) }}</p></x-ui.card>
                    @else
                        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            @foreach($list as $session)
                                @php($p = $sessionProgress[$session->id] ?? ['total' => 0, 'done' => 0])
                                <x-ui.card class="space-y-1">
                                    <h3 class="text-base font-bold text-heading"><a href="{{ route('sessions.show', $session->id) }}" class="hover:underline">{{ $session->title }}</a></h3>
                                    <p class="text-xs text-muted">{{ $session->starts_at?->translatedFormat('j M Y, g:i A') ?? __('ui.sessions.no_date') }}@if($session->location) · {{ $session->location }}@endif</p>
                                    <p class="flex flex-wrap gap-1"><x-ui.badge variant="info">{{ __('ui.sessions.mode_'.$session->mode) }}</x-ui.badge>
                                        @if($session->status === 'cancelled')<x-ui.badge variant="danger">{{ __('ui.sessions.cancelled') }}</x-ui.badge>@endif
                                        @if($p['total'] > 0)<x-ui.badge :variant="$p['done'] >= $p['total'] ? 'success' : 'neutral'">{{ __('ui.ov.days_attended', ['done' => $p['done'], 'total' => $p['total']]) }}</x-ui.badge>@endif</p>
                                </x-ui.card>
                            @endforeach
                        </div>
                    @endif
                </section>
            @endforeach
            @if($runs->isNotEmpty())
                <section class="space-y-3">
                    <h2 class="text-lg font-bold text-heading">{{ __('ui.ov.sessions_run') }}</h2>
                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach($runs as $session)
                            <x-ui.card class="space-y-2">
                                <h3 class="text-base font-bold text-heading"><a href="{{ route('sessions.show', $session->id) }}" class="hover:underline">{{ $session->title }}</a></h3>
                                <p class="text-xs text-muted">{{ $session->starts_at?->translatedFormat('j M Y, g:i A') }}</p>
                                <x-ui.button :href="route('sessions.attendance', $session->id)" size="sm" variant="outline" icon="user-check">{{ __('ui.sessions.tab_attendance') }}</x-ui.button>
                            </x-ui.card>
                        @endforeach
                    </div>
                </section>
            @endif
        </x-ui.tab-panel>

        {{-- -------------------------------------------------------- certificates --}}
        <x-ui.tab-panel name="certificates" class="py-5">
            @if($certificates->isEmpty())
                <x-ui.card><x-ui.empty-state icon="certificate" :title="__('ui.ov.certs_none')" /></x-ui.card>
            @else
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach($certificates as $certificate)
                        @php($courseItem = $certItems->get($certificate->learning_item_id))
                        <x-ui.card class="space-y-2">
                            <p class="flex items-center gap-2 font-bold text-heading"><x-ui.icon name="certificate" class="text-brand" /> {{ $certificate->title }}</p>
                            <p class="text-xs text-muted">{{ __('ui.ov.issued', ['date' => $certificate->issued_at?->translatedFormat('j M Y')]) }} · {{ $certificate->code }}</p>
                            <div class="flex gap-2">
                                @if($courseItem?->type === 'course')<x-ui.button :href="route('certificate_download', $courseItem->source_id)" size="sm" variant="outline" icon="download">{{ __('ui.ov.download') }}</x-ui.button>@endif
                                <x-ui.button :href="$certificate->verifyUrl()" size="sm" variant="ghost">{{ __('ui.ov.verify') }}</x-ui.button>
                            </div>
                        </x-ui.card>
                    @endforeach
                </div>
            @endif
        </x-ui.tab-panel>

        {{-- ------------------------------------------------------------- surveys --}}
        <x-ui.tab-panel name="surveys" class="py-5">
            @include('themes.summit.sessions._survey-list', ['table' => $surveyTable])
        </x-ui.tab-panel>

        {{-- ---------------------------------------------------------- transcript --}}
        <x-ui.tab-panel name="transcript" class="py-5">
            @include('themes.summit.dashboard._transcript', ['records' => $groups['completed'], 'certificates' => $certByItem, 'user' => $auth_user])
        </x-ui.tab-panel>

        {{-- --------------------------------------------------------------- saved --}}
        <x-ui.tab-panel name="saved" class="py-5">
            @if($saved->isEmpty())
                <x-ui.card><x-ui.empty-state icon="heart" :title="__('ui.my.empty')" /></x-ui.card>
            @else
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">@foreach($saved as $course)<x-ui.course-card :course="$course" />@endforeach</div>
            @endif
        </x-ui.tab-panel>
    </x-ui.tabs>
</div>
@endsection
