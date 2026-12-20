import { readonly, ref } from 'vue';

export type ThemeMode = 'light' | 'dark' | 'system';
export type ResolvedTheme = 'light' | 'dark';
export const colorPalettes = [
    {
        value: 'agro',
        swatch: 'var(--palette-agro-swatch)',
        label: { en: 'Agro green', bn: 'এগ্রো সবুজ' },
    },
    {
        value: 'ocean',
        swatch: 'var(--palette-ocean-swatch)',
        label: { en: 'Ocean blue', bn: 'সমুদ্র নীল' },
    },
    { value: 'amber', swatch: 'var(--palette-amber-swatch)', label: { en: 'Amber', bn: 'অ্যাম্বার' } },
    { value: 'violet', swatch: 'var(--palette-violet-swatch)', label: { en: 'Violet', bn: 'বেগুনি' } },
    { value: 'teal', swatch: 'var(--palette-teal-swatch)', label: { en: 'Teal', bn: 'নীলাভ সবুজ' } },
] as const;
export type ColorPalette = (typeof colorPalettes)[number]['value'];

const STORAGE_KEY = 'afms-theme';
const PALETTE_STORAGE_KEY = 'afms-color-palette';
const mode = ref<ThemeMode>('system');
const resolved = ref<ResolvedTheme>('light');
const palette = ref<ColorPalette>('agro');
let initialized = false;

function isColorPalette(value: string | null): value is ColorPalette {
    return colorPalettes.some((option) => option.value === value);
}

function systemPrefersDark(): boolean {
    return window.matchMedia('(prefers-color-scheme: dark)').matches;
}

function apply(): void {
    const dark = mode.value === 'dark' || (mode.value === 'system' && systemPrefersDark());
    const root = document.documentElement;
    root.classList.toggle('dark', dark);
    root.dataset.colorPalette = palette.value;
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
        const savedPalette = localStorage.getItem(PALETTE_STORAGE_KEY);
        if (isColorPalette(savedPalette)) palette.value = savedPalette;
    } catch {
        // Keep the in-memory defaults when storage is unavailable.
    }
    apply();
    window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => {
        if (mode.value === 'system') apply();
    });
    window.addEventListener('storage', (event) => {
        if (event.key === STORAGE_KEY) {
            mode.value =
                event.newValue === 'light' || event.newValue === 'dark' || event.newValue === 'system'
                    ? event.newValue
                    : 'system';
            apply();
        }
        if (event.key === PALETTE_STORAGE_KEY) {
            palette.value = isColorPalette(event.newValue) ? event.newValue : 'agro';
            apply();
        }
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

    function setPalette(next: ColorPalette): void {
        palette.value = next;
        try {
            localStorage.setItem(PALETTE_STORAGE_KEY, next);
        } catch {
            // Keep the in-memory selection when storage is unavailable.
        }
        apply();
    }

    return {
        mode: readonly(mode),
        resolved: readonly(resolved),
        palette: readonly(palette),
        colorPalettes,
        setTheme,
        setPalette,
    };
}
