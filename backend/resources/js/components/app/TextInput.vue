<script setup lang="ts">
import Input from '@/components/ui/input/Input.vue';

withDefaults(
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

</script>

<template>
    <Input
        :model-value="model ?? ''"
        @update:model-value="(value) => (model = value)"
        :type="type"
        :disabled="disabled"
        :aria-invalid="invalid ? 'true' : 'false'"
    />
</template>
