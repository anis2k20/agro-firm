import { createApp, h, type Component, type DefineComponent } from 'vue';
import { createInertiaApp } from '@inertiajs/vue3';
import Toast, { POSITION, type PluginOptions } from 'vue-toastification';
import AdminLayout from './layouts/AdminLayout.vue';
import { initTheme } from './composables/useTheme';
import { registerGlobalToastListeners } from './composables/useNotify';
import type { FlashMessages } from './types';

interface InertiaPageModule {
    default: DefineComponent & {
        layout?: Component | Component[];
    };
}

const pages = import.meta.glob<InertiaPageModule>('./Pages/**/*.vue');

let appName = 'Agro Farm';

const toastOptions: PluginOptions = {
    position: POSITION.TOP_RIGHT,
    timeout: 4000,
    closeOnClick: true,
    pauseOnFocusLoss: true,
    pauseOnHover: true,
    draggable: true,
    draggablePercent: 0.6,
    showCloseButtonOnHover: false,
    hideProgressBar: false,
    newestOnTop: true,
    maxToasts: 5,
};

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

        const app = createApp({ render: () => h(App, props) });

        app.use(plugin);
        app.use(Toast, toastOptions);

        registerGlobalToastListeners((props.initialPage.props.flash as FlashMessages | undefined) ?? null);

        app.mount(el);
    },
    progress: {
        color: 'var(--primary)',
        showSpinner: true,
    },
});
