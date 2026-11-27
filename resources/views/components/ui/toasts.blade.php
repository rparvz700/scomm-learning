<div class="pointer-events-none fixed inset-x-0 bottom-4 z-[60] flex flex-col items-center gap-2 px-4" aria-live="polite">
    <template x-for="toast in $store.toasts.items" :key="toast.id">
        <div class="pointer-events-auto flex w-full max-w-sm items-start gap-3 rounded-md border border-line bg-surface p-3 text-sm text-ink shadow-popover">
            <span class="flex-1" x-text="toast.message"></span>
            <button type="button" class="cursor-pointer text-muted hover:text-ink" x-on:click="$store.toasts.dismiss(toast.id)" aria-label="{{ __('ui.common.close') }}"><i class="la la-times" aria-hidden="true"></i></button>
        </div>
    </template>
</div>
