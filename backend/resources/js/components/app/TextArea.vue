<script setup lang="ts">
import Textarea from '@/components/ui/textarea/Textarea.vue';

withDefaults(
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

function updateModel(value: string | number): void {
    model.value = String(value);
}

</script>

<template>
    <Textarea
        :model-value="model ?? ''"
        @update:model-value="updateModel"
        :rows="rows"
        :disabled="disabled"
        :aria-invalid="invalid ? 'true' : 'false'"
    />
</template>
