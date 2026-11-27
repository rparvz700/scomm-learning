{{-- Page-change loader. Hidden until resources/js/summit/motion.js starts it; the status line is read out by screen readers. --}}
<div id="page-loader" aria-hidden="true">
    <div class="pl-bar"></div>
    <div class="pl-overlay"><div class="pl-mark"><img src="{{ asset('themes/summit/favicon.svg') }}" alt=""></div></div>
</div>
<div id="page-loader-status" class="sr-only" role="status" aria-live="polite" data-label="{{ __('ui.motion.loading') }}"></div>
{{-- The loader: while a page loads slowly, the whole page is blurred (a real blur of the content, so it is even everywhere) and the logo pulses in the middle.
     The thin progress bar is not part of the page, so it stays sharp. Plain CSS here so it works without rebuilding the assets. --}}
<style>
#page-loader .pl-overlay{inset:0;background:transparent;-webkit-backdrop-filter:none;backdrop-filter:none}
#page-loader .pl-bar{z-index:2}
body>*:not(#page-loader):not(#page-loader-status):not(script):not(style){transition:filter .3s ease}
html.pl-slow body>*:not(#page-loader):not(#page-loader-status):not(script):not(style){filter:blur(22px)}
@media (max-width:640px){html.pl-slow body>*:not(#page-loader):not(#page-loader-status):not(script):not(style){filter:blur(16px)}}
@media (prefers-reduced-motion:no-preference){
    #page-loader{transition:visibility 0s linear .3s}
    html.pl-active #page-loader{transition:visibility 0s}
    #page-loader .pl-overlay{transition:opacity .3s ease}
    body{animation:pg-in .35s ease backwards}
    /* the blocks of every page rise gently from a little below into place, one after another.
       partials/page-rise.blade.php marks the blocks (data-rise) and gives each its start time (--rd). */
    [data-rise]{animation:pg-rise .55s cubic-bezier(.2,.7,.2,1) backwards;animation-delay:var(--rd,0s)}
}
@keyframes pg-in{from{opacity:0}to{opacity:1}}
@keyframes pg-rise{from{opacity:0;transform:translateY(22px)}to{opacity:1;transform:none}}
</style>
