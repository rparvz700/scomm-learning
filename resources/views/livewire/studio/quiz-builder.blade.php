<div class="space-y-6">
    @if($notice)<x-ui.alert type="success" dismissible>{{ $notice }}</x-ui.alert>@endif
    <x-ui.card class="space-y-3">
        <h2 class="text-lg font-bold text-heading">{{ __('ui.quizb.settings') }}</h2>
        <form wire:submit.prevent="saveSettings" class="grid gap-3 sm:grid-cols-4">
            <x-ui.field :label="__('ui.quizb.time_limit')"><x-ui.input type="number" min="0" wire:model="settings.time_limit" /></x-ui.field>
            <x-ui.field :label="__('ui.quizb.questions_limit')" :hint="__('ui.quizb.zero_all')"><x-ui.input type="number" min="0" wire:model="settings.questions_limit" /></x-ui.field>
            <x-ui.field :label="__('ui.quiz.pass_mark_label').' (%)'"><x-ui.input type="number" min="0" max="100" wire:model="settings.passing_score" /></x-ui.field>
            <x-ui.field :label="__('ui.quizb.max_attempts')"><x-ui.input type="number" min="1" max="20" wire:model="settings.max_attempts" /></x-ui.field>
            <div class="sm:col-span-4"><x-ui.field :label="__('ui.quizb.show_answers')" :hint="__('ui.quizb.show_answers_hint')">
                <x-ui.select wire:model="settings.show_answers">@foreach(\App\Models\Attempt::SHOW_ANSWERS as $mode)<option value="{{ $mode }}">{{ __('ui.quizb.show_'.$mode) }}</option>@endforeach</x-ui.select>
            </x-ui.field></div>
            <div class="sm:col-span-4 flex items-center gap-4"><x-ui.checkbox wire:model="settings.gradable" :label="__('ui.quizb.gradable')" /><x-ui.button type="submit" size="sm">{{ __('ui.common.save') }}</x-ui.button></div>
        </form>
    </x-ui.card>

    <section class="space-y-3">
        <div class="flex items-center justify-between"><h2 class="text-lg font-bold text-heading">{{ __('ui.quizb.questions') }} ({{ $questions->count() }})</h2><x-ui.button type="button" size="sm" icon="plus" wire:click="newQuestion">{{ __('ui.quizb.add_question') }}</x-ui.button></div>

        @foreach($questions as $q)
            <x-ui.card wire:key="q-{{ $q->id }}" class="space-y-2">
                <div class="flex items-start gap-2"><div class="min-w-0 flex-1"><p class="font-bold">{{ $q->title }}</p><p class="text-xs text-muted">{{ __('ui.quizb.type_'.$q->type) }} · {{ $q->score }}</p></div>
                    <button type="button" wire:click="move({{ $q->id }}, -1)" class="cursor-pointer p-1.5" aria-label="{{ __('ui.outline.up') }}"><x-ui.icon name="arrow-up" /></button>
                    <button type="button" wire:click="move({{ $q->id }}, 1)" class="cursor-pointer p-1.5" aria-label="{{ __('ui.outline.down') }}"><x-ui.icon name="arrow-down" /></button>
                    <button type="button" wire:click="edit({{ $q->id }})" class="cursor-pointer p-1.5 text-link" aria-label="{{ __('ui.common.edit') }}"><x-ui.icon name="edit" /></button>
                    <button type="button" wire:click="deleteQuestion({{ $q->id }})" wire:confirm="{{ __('ui.outline.confirm_delete') }}" class="cursor-pointer p-1.5 text-danger-text" aria-label="{{ __('ui.common.delete') }}"><x-ui.icon name="trash" /></button></div>
                @if($editing !== $q->id)
                    <ul class="text-sm">@foreach($options->get($q->id, collect()) as $o)<li class="flex items-center gap-2">@if($o->is_correct)<x-ui.icon name="check-circle" class="text-success-text" /><span class="sr-only">{{ __('ui.quiz.correct') }}</span>@else<x-ui.icon name="circle" class="text-muted" />@endif {{ $o->title }}</li>@endforeach</ul>
                @endif
            </x-ui.card>
            @if($editing === $q->id)@include('livewire.studio.quiz-question-form')@endif
        @endforeach

        @if($adding)@include('livewire.studio.quiz-question-form')@endif
    </section>
</div>
