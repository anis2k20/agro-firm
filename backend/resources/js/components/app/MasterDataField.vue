<script setup lang="ts">
import { computed } from 'vue';
import FormField from '@/components/app/FormField.vue';
import TextInput from '@/components/app/TextInput.vue';
import TextArea from '@/components/app/TextArea.vue';
import Select from '@/components/app/Select.vue';
import Checkbox from '@/components/app/Checkbox.vue';
import type { MasterDataField } from '@/types';

const props = defineProps<{
    field: MasterDataField;
    error?: string;
    errors?: Partial<Record<string, string>>;
    noneLabel?: string;
}>();

const model = defineModel<string | number | boolean | null>({ default: null });

const fieldId = computed(() => `field-${props.field.name}`);

const selectOptions = computed(() =>
    Object.entries(props.field.options ?? {}).map(([value, label]) => ({ value, label })),
);

const fieldErrors = computed<string[]>(() => {
    const messages: string[] = [];
    const direct = props.error ?? props.errors?.[props.field.name];

    if (direct) {
        messages.push(direct);
    }

    if (props.errors) {
        const prefix = `${props.field.name}.`;

        for (const [key, message] of Object.entries(props.errors)) {
            if (key.startsWith(prefix) && message) {
                messages.push(message);
            }
        }
    }

    return Array.from(new Set(messages));
});

const hasError = computed(() => fieldErrors.value.length > 0);

const textModel = computed<string>({
    get: () => (model.value === null || model.value === undefined ? '' : String(model.value)),
    set: (value: string) => {
        model.value = value;
    },
});

const selectModel = computed<string | number | null>({
    get: () =>
        model.value === null || model.value === undefined || model.value === false
            ? null
            : (model.value as string | number),
    set: (value: string | number | null) => {
        model.value = value;
    },
});

const boolModel = computed<boolean>({
    get: () => Boolean(model.value),
    set: (value: boolean) => {
        model.value = value;
    },
});

const inputType = computed<'text' | 'tel' | 'email' | 'number'>(() => {
    if (props.field.type === 'number' || props.field.type === 'tel' || props.field.type === 'email') {
        return props.field.type;
    }

    return 'text';
});
</script>

<template>
    <div v-if="field.type === 'checkbox'" class="space-y-1.5">
        <Checkbox :id="fieldId" v-model="boolModel" :label="field.label" />
        <p v-for="message in fieldErrors" :key="message" class="text-xs font-medium text-destructive" role="alert">
            {{ message }}
        </p>
    </div>

    <FormField
        v-else
        :label="field.label"
        :for-id="fieldId"
        :error="fieldErrors[0] ?? null"
        :hint="field.hint"
        :required="field.required"
    >
        <Select
            v-if="field.type === 'select'"
            :id="fieldId"
            v-model="selectModel"
            :options="selectOptions"
            :placeholder="field.required ? undefined : (noneLabel ?? '—')"
            :invalid="hasError"
        />
        <TextArea
            v-else-if="field.type === 'textarea' || field.type === 'pairs'"
            :id="fieldId"
            v-model="textModel"
            :rows="field.rows ?? (field.type === 'pairs' ? 4 : 3)"
            :maxlength="field.maxlength"
            :placeholder="field.placeholder"
            :invalid="hasError"
            :aria-required="field.required ? 'true' : 'false'"
        />
        <TextInput
            v-else
            :id="fieldId"
            v-model="textModel"
            :type="inputType"
            :inputmode="field.type === 'number' ? 'decimal' : undefined"
            :min="field.min"
            :max="field.max"
            :step="field.step"
            :maxlength="field.maxlength"
            :placeholder="field.placeholder"
            :invalid="hasError"
            :aria-required="field.required ? 'true' : 'false'"
        />
    </FormField>

    <p
        v-for="message in fieldErrors.slice(1)"
        :key="message"
        class="text-xs font-medium text-destructive"
        role="alert"
    >
        {{ message }}
    </p>
</template>
