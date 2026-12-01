import './bootstrap';

import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';

import { enhanceLegacy } from './ui/legacy';
import { themeStore } from './ui/theme';

Alpine.plugin(collapse);

// Tema (modo claro/oscuro y propuesta) compartido por el shell y la galería
Alpine.store('ui', themeStore());

// Estado del shell moderno: cajón de navegación en móvil
Alpine.data('crmShell', () => ({
    drawer: false,
    init() {
        // Al pasar a escritorio se cierra el cajón (si quedó abierto en móvil)
        const media = window.matchMedia('(min-width: 1024px)');
        const close = () => {
            if (media.matches) this.drawer = false;
        };
        media.addEventListener ? media.addEventListener('change', close) : media.addListener(close);
        this.$watch('drawer', (open) => {
            document.documentElement.style.overflow = open ? 'hidden' : '';
        });
    },
}));

window.Alpine = Alpine;

Alpine.start();

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', enhanceLegacy);
} else {
    enhanceLegacy();
}
