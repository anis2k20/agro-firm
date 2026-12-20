<script setup lang="ts">
import type { AcceptableValue } from 'reka-ui';
import NativeSelect from '@/components/ui/native-select/NativeSelect.vue';
import NativeSelectOption from '@/components/ui/native-select/NativeSelectOption.vue';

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

function updateModel(value: AcceptableValue): void {
    if (typeof value === 'string' || typeof value === 'number') {
        model.value = value;
    }
}
</script>

<template>
    <NativeSelect
        :model-value="model ?? ''"
        @update:model-value="updateModel"
        :disabled="disabled"
        :aria-invalid="invalid ? 'true' : 'false'"
    >
        <NativeSelectOption v-if="placeholder" value="">{{ placeholder }}</NativeSelectOption>
        <NativeSelectOption v-for="option in options" :key="option.value" :value="option.value">
            {{ option.label }}
        </NativeSelectOption>
    </NativeSelect>
</template>
