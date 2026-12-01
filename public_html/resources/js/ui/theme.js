/**
 * Tema de la UI moderna: modo (light | dark | system) y propuesta (coral | azul | ambar | minimal | washi).
 * Se guarda por navegador en localStorage («crm-ui»); el <head> lo aplica antes de pintar (layouts/moderna/head).
 */
const KEY = 'crm-ui';
const THEMES = ['coral', 'azul', 'ambar', 'minimal', 'washi'];
const MODES = ['light', 'dark', 'system'];

function read() {
    try {
        return JSON.parse(window.localStorage.getItem(KEY) || '{}') || {};
    } catch (e) {
        return {};
    }
}

function write(value) {
    try {
        window.localStorage.setItem(KEY, JSON.stringify(value));
    } catch (e) {
        // Sin almacenamiento (modo privado): el tema dura solo esta página
    }
}

const prefersDark = () => !!(window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches);

export function themeStore() {
    const saved = read();

    return {
        theme: THEMES.includes(saved.theme) ? saved.theme : 'coral',
        mode: MODES.includes(saved.mode) ? saved.mode : 'light',
        dark: document.documentElement.getAttribute('data-mode') === 'dark',

        init() {
            this.apply();
            if (window.matchMedia) {
                const media = window.matchMedia('(prefers-color-scheme: dark)');
                const onChange = () => this.mode === 'system' && this.apply();
                media.addEventListener ? media.addEventListener('change', onChange) : media.addListener(onChange);
            }
        },

        setMode(mode) {
            this.mode = MODES.includes(mode) ? mode : 'light';
            this.save();
        },

        setTheme(theme) {
            this.theme = THEMES.includes(theme) ? theme : 'coral';
            this.save();
        },

        save() {
            write({ theme: this.theme, mode: this.mode });
            this.apply();
        },

        apply() {
            const root = document.documentElement;
            this.dark = this.mode === 'dark' || (this.mode === 'system' && prefersDark());
            root.setAttribute('data-mode', this.dark ? 'dark' : 'light');
            if (this.theme === 'coral') {
                root.removeAttribute('data-theme');
            } else {
                root.setAttribute('data-theme', this.theme);
            }
        },
    };
}
