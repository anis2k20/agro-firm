<script setup lang="ts">
import { computed, useId, ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import ConfirmDialog from '@/components/app/ConfirmDialog.vue';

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
        <input
            :id="inputId"
            v-model="form.void_reason"
            type="text"
            name="void_reason"
            class="block w-44 rounded-lg border bg-card px-2 py-1 text-sm text-foreground shadow-sm outline-none transition-colors focus:border-ring focus:ring-2 focus:ring-ring/30"
            :class="errorMessage ? 'border-destructive' : 'border-input'"
            :minlength="minlength"
            :maxlength="maxlength"
            required
            :placeholder="placeholder"
            :aria-invalid="errorMessage ? 'true' : 'false'"
        />
        <button
            type="submit"
            class="rounded-lg bg-destructive px-3 py-1.5 text-sm font-medium text-destructive-foreground hover:bg-destructive/90 disabled:opacity-60"
            :disabled="form.processing"
        >
            {{ actionLabel }}
        </button>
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
