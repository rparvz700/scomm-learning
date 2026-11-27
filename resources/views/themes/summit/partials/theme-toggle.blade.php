{{-- Light / dark toggle. Remembered in the browser and, when signed in, saved to the profile. --}}
<button type="button"
        x-data="themeToggle(@js(auth()->check() ? route('preferences.theme') : null))"
        x-on:click="toggle"
        :aria-pressed="dark.toString()"
        :aria-label="dark ? @js(__('ui.theme.to_light')) : @js(__('ui.theme.to_dark'))"
        :title="dark ? @js(__('ui.theme.to_light')) : @js(__('ui.theme.to_dark'))"
        class="cursor-pointer rounded-sm p-2 text-xl text-white hover:bg-white/15">
    <i class="la" :class="dark ? 'la-sun' : 'la-moon'" aria-hidden="true"></i>
</button>
