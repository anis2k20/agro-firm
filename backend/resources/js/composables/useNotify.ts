import { router } from '@inertiajs/vue3';
import { useToast } from 'vue-toastification';
import type { AppPageProps, FlashMessages } from '@/types';

const messages = {
    en: {
        validation: 'Please fix the highlighted fields.',
        forbidden: 'You do not have permission to perform this action.',
        expired: 'Your session has expired. Please sign in again.',
        notFound: 'The requested record was not found.',
        server: 'Something went wrong. Please try again.',
        network: 'Network error. Please check your connection.',
    },
    bn: {
        validation: 'হাইলাইট করা ঘরগুলো ঠিক করুন।',
        forbidden: 'এই কাজটি করার অনুমতি আপনার নেই।',
        expired: 'আপনার সেশন মেয়াদোত্তীর্ণ হয়েছে। আবার সাইন ইন করুন।',
        notFound: 'অনুরোধ করা রেকর্ডটি পাওয়া যায়নি।',
        server: 'কিছু ভুল হয়েছে। আবার চেষ্টা করুন।',
        network: 'নেটওয়ার্ক সমস্যা। আপনার ইন্টারনেট সংযোগ পরীক্ষা করুন।',
    },
} as const;

function currentMessages(): (typeof messages)['en'] | (typeof messages)['bn'] {
    return document.documentElement.lang === 'bn' ? messages.bn : messages.en;
}

export function firstErrorMessage(value: unknown): string | undefined {
    if (typeof value === 'string' && value.trim() !== '') {
        return value;
    }

    if (Array.isArray(value)) {
        for (const item of value) {
            const message = firstErrorMessage(item);

            if (message) {
                return message;
            }
        }
    } else if (value !== null && typeof value === 'object') {
        for (const item of Object.values(value as Record<string, unknown>)) {
            const message = firstErrorMessage(item);

            if (message) {
                return message;
            }
        }
    }

    return undefined;
}

export function useNotify() {
    const toast = useToast();

    return {
        success(message: string): void {
            toast.success(message);
        },
        error(message: string): void {
            toast.error(message);
        },
        warning(message: string): void {
            toast.warning(message);
        },
        info(message: string): void {
            toast.info(message);
        },
        validation(errors: unknown = {}): void {
            toast.error(firstErrorMessage(errors) ?? currentMessages().validation);
        },
        httpError(status?: number): void {
            const copy = currentMessages();

            if (status === 403) {
                toast.error(copy.forbidden);
            } else if (status === 419) {
                toast.error(copy.expired);
            } else if (status === 404) {
                toast.error(copy.notFound);
            } else {
                toast.error(copy.server);
            }
        },
        networkError(): void {
            toast.error(currentMessages().network);
        },
    };
}

let listenersRegistered = false;

function notifyFlash(notify: ReturnType<typeof useNotify>, flash?: FlashMessages | null): void {
    if (flash?.success) {
        notify.success(flash.success);
    }

    if (flash?.error) {
        notify.error(flash.error);
    }
}

/**
 * Registers Inertia-wide toast feedback for server flash messages, validation
 * errors, HTTP exceptions and network failures. Call once from app.ts.
 */
export function registerGlobalToastListeners(initialFlash?: FlashMessages | null): void {
    const notify = useNotify();

    notifyFlash(notify, initialFlash);

    if (listenersRegistered) {
        return;
    }

    listenersRegistered = true;

    router.on('success', (event) => {
        const props = event.detail.page.props as Partial<AppPageProps>;

        notifyFlash(notify, props.flash);
    });

    router.on('error', (event) => {
        notify.validation(event.detail.errors);
    });

    router.on('httpException', (event) => {
        notify.httpError(event.detail.response.status);
    });

    router.on('networkError', () => {
        notify.networkError();
    });
}
