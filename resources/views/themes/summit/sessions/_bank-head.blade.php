{{-- Title row of the question bank screens: heading, breadcrumb, the two lists to switch between, and the create button. --}}
<x-ui.breadcrumb :items="[__('ui.sessions.title') => route('sessions.index'), $title => null]" />
<div class="flex flex-wrap items-center justify-between gap-3">
    <h1 class="text-3xl font-bold text-heading">{{ $title }}</h1>
    @if($create)<x-ui.button :href="$create" icon="plus">{{ $createLabel }}</x-ui.button>@endif
</div>
<nav class="flex gap-6 border-b border-line" aria-label="{{ __('ui.sessions.questions') }}">
    @foreach(['questions' => [route('sessions.questions'), __('ui.qbank.tab_questions')], 'kpis' => [route('sessions.kpis'), __('ui.qbank.tab_kpis')]] as $key => [$href, $label])
        <a href="{{ $href }}" @if($current === $key) aria-current="page" @endif class="-mb-px border-b-[3px] py-3 text-sm font-bold {{ $current === $key ? 'border-heading text-heading' : 'border-transparent text-ink-2 hover:text-ink' }}">{{ $label }}</a>
    @endforeach
</nav>
