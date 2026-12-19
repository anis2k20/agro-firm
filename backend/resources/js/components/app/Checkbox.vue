<script setup lang="ts">
withDefaults(
    defineProps<{
        label: string;
        id?: string;
        disabled?: boolean;
    }>(),
    {
        disabled: false,
    },
);

const model = defineModel<boolean>({ default: false });
</script>

<template>
    <label class="inline-flex items-center gap-2 text-sm text-foreground">
        <input
            :id="id"
            v-model="model"
            type="checkbox"
            :disabled="disabled"
            class="h-4 w-4 rounded border-input accent-primary focus:ring-2 focus:ring-ring/30"
        />
        <span>{{ label }}</span>
    </label>
</template>
