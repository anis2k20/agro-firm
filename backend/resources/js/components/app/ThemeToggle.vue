<script setup lang="ts">
import { useTheme, type ThemeMode } from '@/composables/useTheme';

const { mode, setTheme } = useTheme();

const options: { value: ThemeMode; label: string }[] = [
    { value: 'light', label: 'Light' },
    { value: 'dark', label: 'Dark' },
    { value: 'system', label: 'System' },
];
</script>

<template>
    <div
        role="radiogroup"
        aria-label="Theme"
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
            {{ option.label }}
        </button>
    </div>
</template>
