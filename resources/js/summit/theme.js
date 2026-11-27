// Theme helper: light / dark, remembered per browser and (optionally) per user.
// The <head> snippet in the layout applies the stored choice before first paint (no flash).
const root = document.documentElement;
const mq = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;

window.summitTheme = {
    effective() {
        return root.dataset.theme || (mq && mq.matches ? 'dark' : 'light');
    },
    set(theme, saveUrl = null) {
        root.dataset.theme = theme;
        try { localStorage.setItem('summit-theme', theme); } catch (e) { /* private mode */ }

        if (saveUrl) {
            const token = document.querySelector('meta[name="csrf-token"]')?.content;
            fetch(saveUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, Accept: 'application/json' },
                body: JSON.stringify({ theme }),
                credentials: 'same-origin',
            }).catch(() => {});
        }
    },
};
