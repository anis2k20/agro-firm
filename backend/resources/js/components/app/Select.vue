<script setup lang="ts">
import { computed } from 'vue';

interface SelectOption {
    value: string | number;
    label: string;
}

const props = withDefaults(
    defineProps<{
        options: SelectOption[];
        placeholder?: string;
        invalid?: boolean;
        disabled?: boolean;
    }>(),
    {
        invalid: false,
        disabled: false,
    },
);

const model = defineModel<string | number | null>({ default: null });

const selectClass = computed(() => [
    'block w-full rounded-lg border bg-card px-3 py-2 text-sm text-foreground shadow-sm outline-none transition-colors',
    'focus:ring-2 focus:ring-ring/30 disabled:cursor-not-allowed disabled:opacity-60',
    props.invalid ? 'border-destructive focus:border-destructive' : 'border-input focus:border-ring',
]);
</script>

<template>
    <select
        v-model="model"
        :disabled="disabled"
        :aria-invalid="invalid ? 'true' : 'false'"
        :class="selectClass"
    >
        <option v-if="placeholder" value="">{{ placeholder }}</option>
        <option v-for="option in options" :key="option.value" :value="option.value">{{ option.label }}</option>
    </select>
</template>
