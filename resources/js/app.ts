import { registerSW } from 'virtual:pwa-register';
import '../css/app.css';

import { router } from '@inertiajs/vue3';
import { createInertiaApp, usePage } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import type { DefineComponent } from 'vue';
import { createApp, h, onMounted, watch } from 'vue';
import { initializeTheme } from './composables/useAppearance';

// import Toast plugin
import Toast, { useToast } from 'vue-toastification';
import 'vue-toastification/dist/index.css';

// Import axios
import axios from 'axios';

// Set up CSRF token for axios requests
const token = document.head.querySelector('meta[name="csrf-token"]');
if (token) {
    axios.defaults.headers.common['X-CSRF-TOKEN'] = token.getAttribute('content');
} else {
    console.error('CSRF token not found');
}
// Refresh session on any Inertia visit
router.on('navigate', () => {
    // Touch session to keep it alive
    axios.post('/refresh-session').catch(() => {});
});
// every 5 minutes
setInterval(() => {
    axios.post('/refresh-session').catch(() => {});
}, 5 * 60 * 1000);


const appName = import.meta.env.VITE_APP_NAME || 'CCMS';

//type for flash messages
interface FlashMessages {
    success?: string;
    error?: string;
}

createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    resolve: (name) =>
        resolvePageComponent(
            `./pages/${name}.vue`,
            import.meta.glob<DefineComponent>('./pages/**/*.vue')
        ),
    setup({ el, App, props, plugin }) {
        const vueApp = createApp({ render: () => h(App, props) });

        vueApp.use(plugin);

        //register Toast globally
        vueApp.use(Toast, {
            position: 'top-right',
            timeout: 3000,
        });

        //global mixin para sa flash messages
        vueApp.mixin({
            setup() {
                const page = usePage();
                const toast = useToast();

                // show immediately on page load
                onMounted(() => {
                    const flash = page.props.flash as FlashMessages;
                    if (flash?.success) toast.success(flash.success);
                    if (flash?.error) toast.error(flash.error);
                });

                // watch flash changes when navigating
                watch(
                    () => page.props.flash as FlashMessages,
                    (flash) => {
                        if (flash?.success) toast.success(flash.success);
                        if (flash?.error) toast.error(flash.error);
                    },
                    { deep: true }
                );
            },
        });

        vueApp.mount(el);
    },
    progress: {
        color: '#4B5563',
    },
});

// This will set light / dark mode on page load...
initializeTheme();

registerSW({
    immediate: true,
    onNeedRefresh() {
        console.log('New content available, refresh the app!');
    },
    onOfflineReady() {
        console.log('App ready to work offline!');
    },
});