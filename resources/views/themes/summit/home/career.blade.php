<section aria-labelledby="h-career" x-reveal>
    <div class="flex flex-wrap items-center justify-between gap-5 rounded-lg border border-line bg-surface p-6 sm:p-8">
        <div class="flex items-center gap-5">
            <span class="grid h-14 w-14 shrink-0 place-items-center rounded-full bg-brand text-3xl text-on-brand" aria-hidden="true"><x-ui.icon name="bullseye" /></span>
            <div><h2 id="h-career" class="text-2xl font-bold text-heading">{{ __('ui.career.home_title') }}</h2><p class="mt-1 text-base text-muted">{{ __('ui.career.home_text') }}</p></div>
        </div>
        <x-ui.button :href="route('career.index')" icon="angle-right">{{ __('ui.career.plan') }}</x-ui.button>
    </div>
</section>
