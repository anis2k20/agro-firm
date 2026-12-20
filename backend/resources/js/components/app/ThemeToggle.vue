<script setup lang="ts">
import { useTheme, type ThemeMode } from '@/composables/useTheme';
import Button from '@/components/ui/button/Button.vue';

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
        <Button
            v-for="option in options"
            :key="option.value"
            type="button"
            role="radio"
            :aria-checked="mode === option.value"
            size="sm"
            :variant="mode === option.value ? 'secondary' : 'ghost'"
            @click="setTheme(option.value)"
        >
            {{ option.label }}
        </Button>
    </div>
</template>
