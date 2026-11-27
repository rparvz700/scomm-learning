<section aria-labelledby="h-squiz" x-reveal>
    <div class="flex flex-wrap items-center justify-between gap-6 rounded-lg border border-line bg-surface p-6 sm:p-8">
        <div class="flex items-center gap-5">
            <span class="grid h-14 w-14 shrink-0 place-items-center rounded-full bg-brand text-3xl text-on-brand" aria-hidden="true"><x-ui.icon name="trophy" /></span>
            <div>
                <h2 id="h-squiz" class="text-2xl font-bold text-heading">{{ $d['label'] }}</h2>
                <p class="mt-1 text-base text-muted">{{ $d['text'] }}</p>
            </div>
        </div>
        <x-ui.button :href="$d['url']" target="_blank" rel="noopener noreferrer" icon="external-link-alt">{{ __('ui.squiz.play') }}<span class="sr-only"> {{ __('ui.squiz.new_tab') }}</span></x-ui.button>
    </div>
</section>
