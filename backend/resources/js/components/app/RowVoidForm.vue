<script setup lang="ts">
import { useId, ref } from 'vue';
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
    }>(),
    {
        minlength: 1,
        maxlength: 200,
    },
);

const inputId = useId();
const form = useForm({ void_reason: '' });
const confirming = ref(false);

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
            :class="form.errors.void_reason ? 'border-destructive' : 'border-input'"
            :minlength="minlength"
            :maxlength="maxlength"
            required
            :placeholder="placeholder"
            :aria-invalid="form.errors.void_reason ? 'true' : 'false'"
        />
        <button
            type="submit"
            class="rounded-lg bg-destructive px-3 py-1.5 text-sm font-medium text-destructive-foreground hover:bg-destructive/90 disabled:opacity-60"
            :disabled="form.processing"
        >
            {{ actionLabel }}
        </button>
        <p v-if="form.errors.void_reason" class="w-full text-xs font-medium text-destructive" role="alert">
            {{ form.errors.void_reason }}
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
