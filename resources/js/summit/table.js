// Live tables: a search box and page links inside [data-live-table] fetch the new rows from the server and swap them in, without a reload.
// Without JavaScript the same form and links simply load the page. Everything is a normal GET, so the address bar and Back button keep working.
const SELECTOR = '[data-live-table]';
let timer = null;
let controller = null;
let used = false;

async function load(url, region, { push = true, keepFocus = null } = {}) {
    controller && controller.abort();
    controller = new AbortController();
    region.setAttribute('aria-busy', 'true');
    region.classList.add('opacity-60');
    try {
        const res = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'text/html' }, credentials: 'same-origin', signal: controller.signal });
        if (!res.ok || !res.headers.get('content-type')?.includes('html')) throw new Error('bad');
        const doc = new DOMParser().parseFromString(await res.text(), 'text/html');
        const index = [...document.querySelectorAll(SELECTOR)].indexOf(region);
        const fresh = doc.querySelectorAll(SELECTOR)[index];
        if (!fresh) throw new Error('missing');
        region.innerHTML = fresh.innerHTML;
        if (push) used = true;
        if (push) history.pushState({ liveTable: true }, '', url);
        if (keepFocus) {
            const input = region.querySelector('input[type="search"]');
            if (input) { input.focus(); input.setSelectionRange(input.value.length, input.value.length); }
        }
    } catch (e) {
        if (e.name === 'AbortError') return;
        location.href = url;   // anything unexpected: do it the plain way
        return;
    } finally {
        region.removeAttribute('aria-busy');
        region.classList.remove('opacity-60');
    }
}

function urlFor(form) {
    const url = new URL(form.action || location.href, location.href);
    const data = new FormData(form);
    url.search = '';
    for (const [key, value] of data) if (value !== '' && key !== 'page') url.searchParams.append(key, value);
    return url.toString();
}

document.addEventListener('input', (e) => {
    const input = e.target;
    if (!(input instanceof HTMLInputElement) || input.type !== 'search') return;
    const region = input.closest(SELECTOR);
    const form = input.closest('form[data-table-search]');
    if (!region || !form) return;
    clearTimeout(timer);
    timer = setTimeout(() => load(urlFor(form), region, { keepFocus: true }), 350);
});

document.addEventListener('submit', (e) => {
    const form = e.target;
    const region = form instanceof HTMLFormElement ? form.closest(SELECTOR) : null;
    if (!region || !form.hasAttribute('data-table-search')) return;
    e.preventDefault();
    clearTimeout(timer);
    load(urlFor(form), region, { keepFocus: true });
});

document.addEventListener('click', (e) => {
    const a = e.target instanceof Element ? e.target.closest('a[href]') : null;
    const region = a ? a.closest(SELECTOR) : null;
    if (!a || !region || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || a.target) return;
    if (!a.closest('nav[aria-label], [data-table-search]') && !a.hasAttribute('data-live-link')) return;   // only page links, "clear" and sort links
    e.preventDefault();
    load(a.href, region);
    region.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
});

window.addEventListener('popstate', () => {
    // Back and Forward between searches: reload the page itself (cheap, and always right)
    if (used) location.reload();
});
