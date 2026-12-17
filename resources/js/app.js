import './bootstrap';
import '../css/app.css';
import { createApp, h } from 'vue';
import { createInertiaApp } from '@inertiajs/vue3';
import { ZiggyVue } from 'ziggy';
import AppLayout from '@/Layouts/AppLayout.vue';

const pages = import.meta.glob('./Pages/**/*.vue', { eager: true });

createInertiaApp({
    title: (title) => (title ? `${title} - TaskFlow` : 'TaskFlow'),
    resolve: (name) => {
        const page = pages[`./Pages/${name}.vue`];
        if (page.default.layout === undefined) page.default.layout = AppLayout;
        return page;
    },
    setup({ el, App, props, plugin }) {
        createApp({ render: () => h(App, props) }).use(plugin).use(ZiggyVue).mount(el);
    },
    progress: { color: '#2563eb' },
});
