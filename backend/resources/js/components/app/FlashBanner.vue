<script setup lang="ts">
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import type { AppPageProps } from '@/types';

const props = withDefaults(
    defineProps<{
        errorsSummary?: string;
    }>(),
    {
        errorsSummary: 'Please fix the highlighted fields.',
    },
);

const page = usePage<AppPageProps>();

const success = computed(() => page.props.flash?.success ?? null);
const error = computed(() => page.props.flash?.error ?? null);
const hasErrors = computed(() => Object.keys(page.props.errors ?? {}).length > 0);
</script>

<template>
    <div v-if="success || error || hasErrors" class="mb-4 space-y-2">
        <div
            v-if="success"
            role="status"
            class="rounded-lg border border-success bg-success-soft px-3 py-2 text-sm text-success-soft-foreground"
        >
            {{ success }}
        </div>
        <div
            v-if="error"
            role="alert"
            class="rounded-lg border border-destructive bg-destructive-soft px-3 py-2 text-sm text-destructive-soft-foreground"
        >
            {{ error }}
        </div>
        <div
            v-if="hasErrors"
            role="alert"
            class="rounded-lg border border-destructive bg-destructive-soft px-3 py-2 text-sm text-destructive-soft-foreground"
        >
            {{ props.errorsSummary }}
        </div>
    </div>
</template>
