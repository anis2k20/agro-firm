<script setup lang="ts">
import { computed } from 'vue';

const props = withDefaults(
    defineProps<{
        type?: string;
        invalid?: boolean;
        disabled?: boolean;
    }>(),
    {
        type: 'text',
        invalid: false,
        disabled: false,
    },
);

const model = defineModel<string | number | null>({ default: '' });

const inputClass = computed(() => [
    'block w-full rounded-lg border bg-card px-3 py-2 text-sm text-foreground shadow-sm outline-none transition-colors',
    'placeholder:text-muted-foreground focus:ring-2 focus:ring-ring/30 disabled:cursor-not-allowed disabled:opacity-60',
    props.invalid ? 'border-destructive focus:border-destructive' : 'border-input focus:border-ring',
]);
</script>

<template>
    <input
        v-model="model"
        :type="type"
        :disabled="disabled"
        :aria-invalid="invalid ? 'true' : 'false'"
        :class="inputClass"
    />
</template>
