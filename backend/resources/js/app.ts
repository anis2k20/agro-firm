import { createApp, h, type Component, type DefineComponent } from 'vue';
import { createInertiaApp } from '@inertiajs/vue3';
import AdminLayout from './layouts/AdminLayout.vue';
import { initTheme } from './composables/useTheme';

interface InertiaPageModule {
    default: DefineComponent & {
        layout?: Component | Component[];
    };
}

const pages = import.meta.glob<InertiaPageModule>('./Pages/**/*.vue');

let appName = 'Agro Farm';

initTheme();

void createInertiaApp({
    title: (title) => (title ? `${title} — ${appName}` : appName),
    resolve: async (name) => {
        const importer = pages[`./Pages/${name}.vue`];

        if (!importer) {
            throw new Error(`Inertia page not found: ${name}`);
        }

        const page = await importer();

        if (!page.default.layout) {
            page.default.layout = AdminLayout;
        }

        return page.default;
    },
    setup({ el, App, props, plugin }) {
        appName = (props.initialPage.props.appName as string | undefined) ?? appName;

        createApp({ render: () => h(App, props) })
            .use(plugin)
            .mount(el);
    },
    progress: {
        color: 'var(--primary)',
        showSpinner: true,
    },
});
