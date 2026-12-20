<script setup lang="ts">
import { computed, useId, ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import ConfirmDialog from '@/components/app/ConfirmDialog.vue';
import TextInput from '@/components/app/TextInput.vue';
import Button from '@/components/ui/button/Button.vue';

const props = withDefaults(
    defineProps<{
        url: string;
        placeholder: string;
        actionLabel: string;
        confirmTitle: string;
        confirmMessage: string;
        cancelLabel: string;
        minlength?: number;
        maxlength?: number;
        errorField?: string;
    }>(),
    {
        minlength: 1,
        maxlength: 200,
        errorField: 'void_reason',
    },
);

const inputId = useId();
const form = useForm({ void_reason: '' });
const confirming = ref(false);

const errors = computed<Record<string, string | undefined>>(
    () => form.errors as unknown as Record<string, string | undefined>,
);

const errorMessage = computed(() => errors.value[props.errorField] ?? errors.value.void_reason);

function ask(): void {
    confirming.value = true;
}

function confirm(): void {
    form.post(props.url, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            confirming.value = false;
            form.reset('void_reason');
        },
        onError: () => {
            confirming.value = false;
        },
    });
}
</script>

<template>
    <form class="flex flex-wrap items-center gap-2" @submit.prevent="ask">
        <label class="sr-only" :for="inputId">{{ placeholder }}</label>
        <TextInput
            :id="inputId"
            v-model="form.void_reason"
            type="text"
            name="void_reason"
            class="w-44"
            :invalid="Boolean(errorMessage)"
            :minlength="minlength"
            :maxlength="maxlength"
            required
            :placeholder="placeholder"
        />
        <Button
            type="submit"
            variant="destructive"
            size="sm"
            :disabled="form.processing"
        >
            {{ actionLabel }}
        </Button>
        <p v-if="errorMessage" class="w-full text-xs font-medium text-destructive" role="alert">
            {{ errorMessage }}
        </p>

        <ConfirmDialog
            :show="confirming"
            :title="confirmTitle"
            :message="confirmMessage"
            :confirm-label="actionLabel"
            :cancel-label="cancelLabel"
            :processing="form.processing"
            destructive
            @confirm="confirm"
            @cancel="confirming = false"
        />
    </form>
</template>
