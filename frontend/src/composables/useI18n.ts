import { readonly, ref } from 'vue';
import en from '@/lang/en.json';
import bn from '@/lang/bn.json';

export type Locale = 'bn' | 'en';

const STORAGE_KEY = 'afms-locale';
const messages: Record<Locale, Record<string, unknown>> = { bn, en };
const locale = ref<Locale>('bn');

function lookup(source: Record<string, unknown>, key: string): string | undefined {
    const value = key.split('.').reduce<unknown>((current, part) => {
        if (current !== null && typeof current === 'object' && part in current) {
            return (current as Record<string, unknown>)[part];
        }
        return undefined;
    }, source);

    return typeof value === 'string' ? value : undefined;
}

export function initI18n(): void {
    try {
        const saved = window.localStorage.getItem(STORAGE_KEY);
        if (saved === 'bn' || saved === 'en') {
            locale.value = saved;
        }
    } catch {
        // Storage unavailable: keep default locale.
    }
}

export function setLocale(next: Locale): void {
    locale.value = next;
    try {
        window.localStorage.setItem(STORAGE_KEY, next);
    } catch {
        // Storage unavailable: locale still changes for this session.
    }
}

export function useI18n() {
    function t(key: string): string {
        return (
            lookup(messages[locale.value], key) ??
            lookup(messages.en, key) ??
            key
        );
    }

    return { locale: readonly(locale), t, setLocale };
}
