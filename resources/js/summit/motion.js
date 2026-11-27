// Page-change loader: a thin bar at once, the full loader if the wait is long, a spinner on the button that sent a form.
// Plain script (no framework): it only toggles classes on <html>, so it can never break a page. See docs/design/MOTION_PLAN.md (4a).
const root = document.documentElement;
const SLOW_MS = 400;     // show the full loader after this long
const GIVE_UP_MS = 10000; // never leave a loader on screen longer than this (a download or a failed navigation)
const FILE = /\.(pdf|zip|csv|xlsx?|docx?|pptx?|mp4|mp3)(\?|#|$)/i;
let slowTimer = null;
let giveUpTimer = null;

function stop() {
    clearTimeout(slowTimer);
    clearTimeout(giveUpTimer);
    root.classList.remove('pl-active', 'pl-slow', 'pl-done');
    document.querySelectorAll('.is-busy').forEach((el) => { el.classList.remove('is-busy'); el.removeAttribute('aria-busy'); el.disabled = false; });
}

function start() {
    if (root.classList.contains('pl-active')) return;
    root.classList.add('pl-active');
    const status = document.getElementById('page-loader-status');
    if (status) status.textContent = status.dataset.label || 'Loading';
    try { sessionStorage.setItem('pl-nav', '1'); } catch (e) { /* private mode */ }
    slowTimer = setTimeout(() => root.classList.add('pl-slow'), SLOW_MS);
    giveUpTimer = setTimeout(stop, GIVE_UP_MS);
}

function isPageLink(a, e) {
    if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return false;
    if (a.closest('[data-live-table]')) return false;   // table paging is fetched in place (table.js)
    if (a.hasAttribute('download') || a.hasAttribute('data-no-loader') || (a.target && a.target !== '_self')) return false;
    const href = a.getAttribute('href');
    if (!href || href.startsWith('#') || /^(javascript|mailto|tel):/i.test(href)) return false;
    let url;
    try { url = new URL(a.href, location.href); } catch (err) { return false; }
    if (url.origin !== location.origin || FILE.test(url.pathname + url.search)) return false;
    if (url.pathname === location.pathname && url.search === location.search && url.hash) return false;   // in-page anchor
    return !/[?&](format|export|download)=/i.test(url.search);
}

document.addEventListener('click', (e) => {
    const a = e.target instanceof Element ? e.target.closest('a[href]') : null;
    if (a && isPageLink(a, e)) start();
}, false);

document.addEventListener('submit', (e) => {
    const form = e.target;
    if (!(form instanceof HTMLFormElement) || e.defaultPrevented || form.hasAttribute('data-no-loader') || (form.target && form.target !== '_self') || form.method === 'dialog' || form.hasAttribute('data-table-search')) return;
    if (FILE.test(form.action || '') || /[?&](format|export|download)=/i.test(form.action || '')) return;
    start();
    const button = e.submitter || form.querySelector('button[type="submit"], button:not([type])');
    // disable after the browser has read the form (a disabled button would drop its name and value)
    if (button && !button.hasAttribute('data-keep-enabled')) setTimeout(() => { button.classList.add('is-busy'); button.setAttribute('aria-busy', 'true'); button.disabled = true; }, 0);
}, false);

// coming back with the Back button can restore the page from memory with the loader still on
window.addEventListener('pageshow', (e) => { if (e.persisted) stop(); });
window.addEventListener('pagehide', () => { root.classList.add('pl-done'); });

// the new page: tell screen readers, and put focus on the heading when nothing else has it
document.addEventListener('DOMContentLoaded', () => {
    stop();
    let navigated = false;
    try { navigated = sessionStorage.getItem('pl-nav') === '1'; sessionStorage.removeItem('pl-nav'); } catch (e) { /* private mode */ }
    if (!navigated) return;
    const status = document.getElementById('page-loader-status');
    if (status) status.textContent = '';
    if (document.activeElement === document.body || document.activeElement === null) {
        const h1 = document.querySelector('#main h1');
        if (h1) { h1.setAttribute('tabindex', '-1'); h1.focus({ preventScroll: true }); h1.addEventListener('blur', () => h1.removeAttribute('tabindex'), { once: true }); }
    }
});
