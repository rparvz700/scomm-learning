<x-ui.card class="space-y-3 border-brand" wire:key="form">
    <form wire:submit.prevent="saveQuestion" class="space-y-3">
        <x-ui.field name="title" :label="__('ui.quizb.question')" :error="$errors->first('title') ? __('ui.quizb.err_title') : null" required><x-ui.textarea wire:model="form.title" rows="2" /></x-ui.field>
        <div class="grid gap-3 sm:grid-cols-2">
            <x-ui.field :label="__('ui.quizb.type')"><x-ui.select wire:model.live="form.type">@foreach(['radio', 'checkbox', 'text', 'textarea'] as $t)<option value="{{ $t }}">{{ __('ui.quizb.type_'.$t) }}</option>@endforeach</x-ui.select></x-ui.field>
            <x-ui.field :label="__('ui.quizb.score')"><x-ui.input type="number" min="0" step="0.5" wire:model="form.score" /></x-ui.field>
        </div>
        @if(in_array($form['type'] ?? '', ['radio', 'checkbox']))
            <fieldset class="space-y-2"><legend class="text-sm font-bold">{{ __('ui.quizb.answers') }}</legend>
                @foreach($form['options'] as $i => $o)
                    <div class="flex items-center gap-2" wire:key="opt-{{ $i }}">
                        <button type="button" wire:click="markCorrect({{ $i }})" class="cursor-pointer p-1.5" aria-pressed="{{ $o['correct'] ? 'true' : 'false' }}" aria-label="{{ __('ui.quiz.correct') }}"><x-ui.icon :name="$o['correct'] ? 'check-circle' : 'circle'" class="{{ $o['correct'] ? 'text-success-text' : 'text-muted' }} text-xl" /></button>
                        <x-ui.input wire:model="form.options.{{ $i }}.title" aria-label="{{ __('ui.quizb.answer_n', ['n' => $i + 1]) }}" />
                        <button type="button" wire:click="removeOption({{ $i }})" class="cursor-pointer p-1.5 text-danger-text" aria-label="{{ __('ui.common.delete') }}"><x-ui.icon name="times" /></button>
                    </div>
                @endforeach
                @if($errors->first('options'))<p class="text-xs font-bold text-danger-text" role="alert">{{ __('ui.quizb.err_'.$errors->first('options')) }}</p>@endif
                <x-ui.button type="button" size="sm" variant="ghost" icon="plus" wire:click="addOption">{{ __('ui.quizb.add_answer') }}</x-ui.button>
            </fieldset>
        @else
            <p class="text-sm text-muted">{{ __('ui.quizb.manual_hint') }}</p>
        @endif
        <div class="flex gap-2"><x-ui.button type="submit" size="sm">{{ __('ui.common.save') }}</x-ui.button><x-ui.button type="button" size="sm" variant="ghost" wire:click="cancel">{{ __('ui.common.cancel') }}</x-ui.button></div>
    </form>
</x-ui.card>
