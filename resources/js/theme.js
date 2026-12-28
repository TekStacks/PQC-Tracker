// Light, Dark and Device. The pre-paint script in the layout settles the theme before first paint; this module takes
// over from it and drives the switcher.
const THEMES = ['light', 'dark', 'device'];
const root = document.documentElement;
const media = window.matchMedia('(prefers-color-scheme: dark)');

let current = normalize(root.dataset.theme || localStorage.getItem('theme'));

function normalize(theme) {
    return THEMES.includes(theme) ? theme : 'device';
}

function paint() {
    const dark = current === 'dark' || (current === 'device' && media.matches);

    root.classList.toggle('dark', dark);
    root.style.colorScheme = dark ? 'dark' : 'light';
}

// Only Device follows the operating system, live.
function listen() {
    media.removeEventListener('change', paint);

    if (current === 'device') {
        media.addEventListener('change', paint);
    }
}

function apply(theme) {
    current = normalize(theme);
    listen();
    paint();
}

function save(url, theme) {
    fetch(url, {
        method: 'PUT',
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
        },
        body: JSON.stringify({ theme }),
    // A failed save still leaves the choice applied here and kept in this browser.
    }).catch(() => {});
}

if (window.themeDeviceListener) {
    media.removeEventListener('change', window.themeDeviceListener);
    delete window.themeDeviceListener;
}
listen();

document.addEventListener('alpine:init', () => {
    const labels = { light: 'Light', dark: 'Dark', device: 'Device' };

    window.Alpine.data('themeSwitcher', (initial) => ({
        open: false,
        theme: normalize(initial),

        init() {
            this.theme = current;
        },

        get label() {
            return labels[this.theme];
        },

        choose(theme) {
            this.theme = normalize(theme);
            this.open = false;
            this.$refs.trigger.focus();

            apply(this.theme);
            localStorage.setItem('theme', this.theme);

            if (this.$root.dataset.saveUrl) {
                save(this.$root.dataset.saveUrl, this.theme);
            }
        },
    }));
});
