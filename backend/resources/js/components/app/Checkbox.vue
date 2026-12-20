<script setup lang="ts">
import { useId } from 'vue';
import Checkbox from '@/components/ui/checkbox/Checkbox.vue';
import Label from '@/components/ui/label/Label.vue';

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

const generatedId = useId();
const model = defineModel<boolean>({ default: false });
</script>

<template>
    <div class="inline-flex items-center gap-2">
        <Checkbox :id="id ?? generatedId" v-model:checked="model" :disabled="disabled" />
        <Label :for="id ?? generatedId">{{ label }}</Label>
    </div>
</template>
