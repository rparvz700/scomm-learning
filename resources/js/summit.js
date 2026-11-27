// Summit theme behaviour. Alpine is provided by Livewire (@livewireScripts); we only register components.
import './summit/theme';
import registerPlayer from './summit/player';
import registerHome from './summit/home';
import './summit/motion';
import './summit/table';

document.addEventListener('alpine:init', () => {
    // Dropdown / disclosure used by the header menus
    window.Alpine.data('dropdown', () => ({
        open: false,
        toggle() { this.open = !this.open; },
        close() { this.open = false; },
    }));

    // Theme toggle (light / dark), remembered in localStorage and (if signed in) in the profile
    window.Alpine.data('themeToggle', (saveUrl = null) => ({
        dark: window.summitTheme.effective() === 'dark',
        toggle() {
            this.dark = !this.dark;
            window.summitTheme.set(this.dark ? 'dark' : 'light', saveUrl);
        },
    }));

    registerPlayer(window.Alpine);
    registerHome(window.Alpine);

    // Accordion item
    window.Alpine.data('accordion', (open = false) => ({
        open,
        toggle() { this.open = !this.open; },
    }));

    // Tabs
    window.Alpine.data('tabs', (initial) => ({
        tab: initial,
        select(name) { this.tab = name; },
    }));

    // Toasts
    window.Alpine.store('toasts', {
        items: [],
        push(message, type = 'info', timeout = 5000) {
            const id = Date.now() + Math.random();
            this.items.push({ id, message, type });
            setTimeout(() => this.dismiss(id), timeout);
        },
        dismiss(id) { this.items = this.items.filter((t) => t.id !== id); },
    });
});

window.toast = (message, type = 'info') => window.Alpine && window.Alpine.store('toasts').push(message, type);
