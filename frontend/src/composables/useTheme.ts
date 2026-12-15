import { readonly, ref } from 'vue';

export type ThemeMode = 'light' | 'dark' | 'system';
export type ResolvedTheme = 'light' | 'dark';

const STORAGE_KEY = 'afms-theme';
const mode = ref<ThemeMode>('system');
const resolved = ref<ResolvedTheme>('light');
let initialized = false;

function systemPrefersDark(): boolean {
    return window.matchMedia('(prefers-color-scheme: dark)').matches;
}

function apply(): void {
    const dark = mode.value === 'dark' || (mode.value === 'system' && systemPrefersDark());
    const root = document.documentElement;
    root.classList.toggle('dark', dark);
    root.style.colorScheme = dark ? 'dark' : 'light';
    resolved.value = dark ? 'dark' : 'light';
    // Keep the PWA / mobile browser bar in the page color.
    const meta = document.querySelector('meta[name="theme-color"]');
    if (meta) {
        meta.setAttribute('content', getComputedStyle(root).getPropertyValue('--background').trim());
    }
}

/** Call once in the app entry (app.ts / main.ts). */
export function initTheme(): void {
    if (initialized) return;
    initialized = true;
    try {
        const saved = localStorage.getItem(STORAGE_KEY);
        if (saved === 'light' || saved === 'dark' || saved === 'system') mode.value = saved;
    } catch {
        /* storage unavailable: stay on system */
    }
    apply();
    window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => {
        if (mode.value === 'system') apply();
    });
}

export function useTheme() {
    function setTheme(next: ThemeMode): void {
        mode.value = next;
        try {
            localStorage.setItem(STORAGE_KEY, next);
        } catch {
            /* ignore */
        }
        apply();
    }
    return { mode: readonly(mode), resolved: readonly(resolved), setTheme };
}
