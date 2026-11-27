{{-- The career card on My learning: the goal and progress, or an invitation to find one. --}}
@php
    $careerGoal = \App\Models\CareerGoal::activeFor($auth_user);
    $careerPath = $careerGoal?->path;
    $careerRecord = $careerPath ? \App\Models\LearningRecord::where('user_id', $auth_user->id)->where('learning_item_id', $careerPath->item()?->id)->first() : null;
@endphp
<x-ui.card class="space-y-2">
    <h2 class="text-lg font-bold text-heading"><x-ui.icon name="bullseye" /> {{ __('ui.career.card_title') }}</h2>
    @if($careerGoal)
        <p class="text-sm text-ink"><strong>{{ __('ui.career.dir_'.$careerGoal->direction) }}</strong>@if($careerPath) · <a href="{{ route('paths.show', $careerPath->id) }}" class="font-bold text-link hover:underline">{{ $careerPath->title }}</a>@endif</p>
        @if($careerRecord)<x-ui.progress :value="$careerRecord->progress" />@elseif(! $careerPath)<p class="text-sm text-muted">{{ __('ui.career.no_path_chosen') }}</p>@endif
        <div class="flex flex-wrap gap-3 text-sm font-bold"><a href="{{ route('career.goal') }}" class="text-link hover:underline">{{ __('ui.career.see_goal') }}</a><a href="{{ route('career.result') }}" class="text-link hover:underline">{{ __('ui.career.see_result') }}</a></div>
    @else
        <p class="text-sm text-muted">{{ __('ui.career.card_text') }}</p>
        <x-ui.button :href="route('career.index')" size="sm" icon="bullseye">{{ __('ui.career.plan') }}</x-ui.button>
    @endif
</x-ui.card>
