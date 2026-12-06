/**
 * [PAGE-DESCRIPTION] Entry point JavaScript frontend Vue 3 + Inertia.js + vue-i18n untuk KambingKu.
 * [CTRL+F ANCHOR] ENTRY-APP-INERTIA-VUE
 * [IMAGE-PLACEHOLDER] Aset logo & mitra dimuat di komponen Vue melalui path /images/logo/ & /images/partners/.
 */

import './bootstrap';
import { createApp, h } from 'vue';
import { createInertiaApp } from '@inertiajs/vue3';
import { i18n } from './i18n';

const appName = 'KambingKu';

createInertiaApp({
    title: (title) => (title ? `${title} — ${appName}` : `${appName} — Digital Goat Farm Assistant`),
    resolve: (name) => {
        const pages = import.meta.glob('./Pages/**/*.vue', { eager: true });
        return pages[`./Pages/${name}.vue`];
    },
    setup({ el, App, props, plugin }) {
        createApp({ render: () => h(App, props) })
            .use(plugin)
            .use(i18n)
            .mount(el);
    },
    progress: {
        color: '#2E7D32',
        showSpinner: false,
    },
});
