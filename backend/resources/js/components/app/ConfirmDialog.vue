<script setup lang="ts">
import { useId } from 'vue';

withDefaults(
    defineProps<{
        show: boolean;
        title: string;
        message: string;
        confirmLabel?: string;
        cancelLabel?: string;
        processing?: boolean;
        destructive?: boolean;
    }>(),
    {
        confirmLabel: 'Confirm',
        cancelLabel: 'Cancel',
        processing: false,
        destructive: false,
    },
);

const emit = defineEmits<{
    confirm: [];
    cancel: [];
}>();

const titleId = useId();
</script>

<template>
    <Teleport to="body">
        <div
            v-if="show"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
            role="presentation"
            @click.self="emit('cancel')"
        >
            <div
                role="dialog"
                aria-modal="true"
                :aria-labelledby="titleId"
                tabindex="-1"
                class="w-full max-w-md rounded-xl border border-border bg-card p-6 shadow-lg"
                @keydown.esc="emit('cancel')"
            >
                <h2 :id="titleId" class="text-lg font-semibold text-foreground">{{ title }}</h2>
                <p class="mt-2 text-sm text-muted-foreground">{{ message }}</p>

                <div class="mt-6 flex justify-end gap-2">
                    <button
                        type="button"
                        class="rounded-lg border border-border bg-card px-3 py-1.5 text-sm font-medium text-foreground hover:bg-accent disabled:opacity-60"
                        :disabled="processing"
                        @click="emit('cancel')"
                    >
                        {{ cancelLabel }}
                    </button>
                    <button
                        type="button"
                        :class="
                            destructive
                                ? 'bg-destructive text-destructive-foreground hover:bg-destructive/90'
                                : 'bg-primary text-primary-foreground hover:bg-primary/90'
                        "
                        class="rounded-lg px-3 py-1.5 text-sm font-medium disabled:opacity-60"
                        :disabled="processing"
                        @click="emit('confirm')"
                    >
                        {{ confirmLabel }}
                    </button>
                </div>
            </div>
        </div>
    </Teleport>
</template>
