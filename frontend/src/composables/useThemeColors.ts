import { computed } from 'vue';
import { useTheme } from './useTheme';

/**
 * Chart libraries need real color strings. Read them from the CSS tokens so
 * charts follow the palette and the active theme. Never write hex in JS/TS.
 */
const TOKENS = [
    'primary', 'foreground', 'muted-foreground', 'border', 'card',
    'success', 'warning', 'destructive', 'info',
    'sector-fish', 'sector-poultry', 'sector-waterfowl', 'sector-goat', 'sector-cattle',
] as const;

export type ThemeColorName = (typeof TOKENS)[number];

export function useThemeColors() {
    const { resolved } = useTheme();
    // Depends on `resolved`, so it recomputes after a theme change.
    const colors = computed<Record<ThemeColorName, string>>(() => {
        void resolved.value;
        const style = getComputedStyle(document.documentElement);
        return Object.fromEntries(
            TOKENS.map((name) => [name, style.getPropertyValue(`--${name}`).trim()]),
        ) as Record<ThemeColorName, string>;
    });
    const sectorSeries = computed(() => [
        colors.value['sector-fish'],
        colors.value['sector-poultry'],
        colors.value['sector-waterfowl'],
        colors.value['sector-goat'],
        colors.value['sector-cattle'],
    ]);
    return { colors, sectorSeries };
}
