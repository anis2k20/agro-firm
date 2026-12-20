<script setup lang="ts">
import DatePicker from '@/components/app/DatePicker.vue';
import Input from '@/components/ui/input/Input.vue';

defineOptions({ inheritAttrs: false });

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
    <DatePicker
        v-if="type === 'date'"
        v-model="model"
        v-bind="$attrs"
        :disabled="disabled"
        :invalid="invalid"
    />
    <Input
        v-else
        v-bind="$attrs"
        :model-value="model ?? ''"
        @update:model-value="(value) => (model = value)"
        :type="type"
        :disabled="disabled"
        :aria-invalid="invalid ? 'true' : 'false'"
    />
</template>
