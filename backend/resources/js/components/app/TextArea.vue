<script setup lang="ts">
import { computed } from 'vue';

const props = withDefaults(
    defineProps<{
        rows?: number;
        invalid?: boolean;
        disabled?: boolean;
    }>(),
    {
        rows: 3,
        invalid: false,
        disabled: false,
    },
);

const model = defineModel<string | null>({ default: '' });

const textareaClass = computed(() => [
    'block w-full rounded-lg border bg-card px-3 py-2 text-sm text-foreground shadow-sm outline-none transition-colors',
    'placeholder:text-muted-foreground focus:ring-2 focus:ring-ring/30 disabled:cursor-not-allowed disabled:opacity-60',
    props.invalid ? 'border-destructive focus:border-destructive' : 'border-input focus:border-ring',
]);
</script>

<template>
    <textarea
        v-model="model"
        :rows="rows"
        :disabled="disabled"
        :aria-invalid="invalid ? 'true' : 'false'"
        :class="textareaClass"
    />
</template>
