<script setup lang="ts">
import { useI18n } from '@/composables/useI18n';
import { useTheme, type ThemeMode } from '@/composables/useTheme';

const { t } = useI18n();
const { mode, setTheme } = useTheme();

const options: { value: ThemeMode; label: string }[] = [
    { value: 'light', label: 'theme.light' },
    { value: 'dark', label: 'theme.dark' },
    { value: 'system', label: 'theme.system' },
];
</script>

<template>
    <div
        role="radiogroup"
        :aria-label="t('theme.label')"
        class="inline-flex items-center gap-0.5 rounded-lg border border-border bg-muted p-0.5"
    >
        <button
            v-for="option in options"
            :key="option.value"
            type="button"
            role="radio"
            :aria-checked="mode === option.value"
            class="rounded-md px-3 py-1.5 text-sm font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
            :class="
                mode === option.value
                    ? 'bg-card text-foreground shadow-sm'
                    : 'text-muted-foreground hover:text-foreground'
            "
            @click="setTheme(option.value)"
        >
            {{ t(option.label) }}
        </button>
    </div>
</template>
