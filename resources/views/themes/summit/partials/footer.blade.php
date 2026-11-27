<footer class="mt-8 bg-navy-950 py-3 text-xs text-navy-300">
    <div class="container-page flex flex-wrap items-center justify-between gap-x-4 gap-y-1">
        <span class="flex items-center gap-2"><img src="{{ asset('themes/summit/brand/logo-mark.svg') }}" alt="" class="size-5">{{ __('ui.footer.part_of') }}</span>
        <span>{{ __('ui.footer.copyright', ['year' => date('Y')]) }}</span>
    </div>
</footer>
