<script setup lang="ts">
import type { AcceptableValue } from 'reka-ui';
import type { HTMLAttributes } from 'vue';
import { CheckIcon, ChevronDownIcon } from '@lucide/vue';
import { computed, useAttrs } from 'vue';
import {
    SelectContent,
    SelectIcon,
    SelectItem,
    SelectItemIndicator,
    SelectItemText,
    SelectPortal,
    SelectRoot,
    SelectTrigger,
    SelectValue,
    SelectViewport,
} from 'reka-ui';
import { cn } from 'cn';

interface SelectOption {
    value: string | number;
    label: string;
}

defineOptions({ inheritAttrs: false });

const props = withDefaults(
    defineProps<{
        options: SelectOption[];
        placeholder?: string;
        invalid?: boolean;
        disabled?: boolean;
        id?: string;
        name?: string;
        required?: boolean;
        class?: HTMLAttributes['class'];
    }>(),
    {
        invalid: false,
        disabled: false,
        required: false,
    },
);

const model = defineModel<string | number | null>({ default: null });
const attrs = useAttrs();

const rootAttrs = computed(() =>
    Object.fromEntries(
        Object.entries(attrs).filter(([key]) => !['aria-label', 'aria-describedby'].includes(key)),
    ),
);

function updateModel(value: AcceptableValue): void {
    if (typeof value === 'string' || typeof value === 'number') {
        model.value = value;
    }
}
</script>

<template>
    <SelectRoot
        :model-value="model ?? undefined"
        :name="name"
        :required="required"
        :disabled="disabled"
        v-bind="rootAttrs"
        @update:model-value="updateModel"
    >
        <SelectTrigger
            :id="id"
            :aria-invalid="invalid ? 'true' : undefined"
            :aria-describedby="attrs['aria-describedby']"
            :aria-label="attrs['aria-label']"
            :class="
                cn(
                    'dark:bg-input/30 border-input focus-visible:border-ring focus-visible:ring-ring/50 aria-invalid:ring-destructive/20 dark:aria-invalid:ring-destructive/40 aria-invalid:border-destructive dark:aria-invalid:border-destructive/50 data-[placeholder]:text-muted-foreground flex h-8 w-full items-center justify-between gap-2 rounded-lg border bg-transparent px-2.5 py-1 text-sm transition-colors focus-visible:ring-3 disabled:pointer-events-none disabled:cursor-not-allowed disabled:opacity-50 outline-none',
                    props.class,
                )
            "
        >
            <SelectValue :placeholder="placeholder" />
            <SelectIcon as-child>
                <ChevronDownIcon class="size-4 text-muted-foreground" aria-hidden="true" />
            </SelectIcon>
        </SelectTrigger>

        <SelectPortal>
            <SelectContent
                position="popper"
                :side-offset="4"
                class="data-[state=open]:animate-in data-[state=closed]:animate-out data-[state=closed]:fade-out-0 data-[state=open]:fade-in-0 data-[state=closed]:zoom-out-95 data-[state=open]:zoom-in-95 z-50 max-h-(--reka-select-content-available-height) min-w-(--reka-select-trigger-width) overflow-x-hidden overflow-y-auto rounded-lg border border-border bg-popover p-1 text-popover-foreground shadow-md"
            >
                <SelectViewport>
                    <SelectItem
                        v-for="option in options"
                        :key="option.value"
                        :value="option.value"
                        :text-value="option.label"
                        class="focus:bg-accent focus:text-accent-foreground relative flex w-full cursor-default select-none items-center rounded-md py-1.5 pr-8 pl-2.5 text-sm outline-none data-[disabled]:pointer-events-none data-[disabled]:opacity-50"
                    >
                        <SelectItemText>{{ option.label }}</SelectItemText>
                        <span class="absolute right-2 flex size-3.5 items-center justify-center">
                            <SelectItemIndicator>
                                <CheckIcon class="size-4" aria-hidden="true" />
                            </SelectItemIndicator>
                        </span>
                    </SelectItem>
                </SelectViewport>
            </SelectContent>
        </SelectPortal>
    </SelectRoot>
</template>
