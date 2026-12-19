import type { AppPageProps } from './index';

declare module '@inertiajs/core' {
    interface InertiaConfig {
        sharedPageProps: AppPageProps;
    }
}

export {};
