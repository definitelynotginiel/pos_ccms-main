import { AppPageProps } from '@/types/index';
import type { Page as InertiaPage, Router } from '@inertiajs/core';
import type { HeadManager } from '@inertiajs/core';
import routeFn, { Config } from 'ziggy-js';

//Ziggy typings
declare module 'ziggy-js' {
    export default function route(
        name: string,
        params?: Record<string, any> | any,
        absolute?: boolean,
        config?: Config
    ): string;
}

// Extend ImportMeta (Vite env)
declare module 'vite/client' {
    interface ImportMetaEnv {
        readonly VITE_APP_NAME: string;
        [key: string]: string | boolean | undefined;
    }

    interface ImportMeta {
        readonly env: ImportMetaEnv;
        readonly glob: <T>(pattern: string) => Record<string, () => Promise<T>>;
    }
}

//Extend Inertia PageProps
declare module '@inertiajs/core' {
    interface PageProps extends AppPageProps {}
}

//Extend Vue instance properties
declare module 'vue' {
    interface ComponentCustomProperties {
        $inertia: Router;
        $page: InertiaPage;
        $headManager: HeadManager;
        route: typeof routeFn;
    }
}
