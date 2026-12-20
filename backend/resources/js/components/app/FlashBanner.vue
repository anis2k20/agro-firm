<script setup lang="ts">
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import Alert from '@/components/ui/alert/Alert.vue';
import AlertDescription from '@/components/ui/alert/AlertDescription.vue';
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
        <Alert
            v-if="success"
            role="status"
            class="border-success bg-success-soft text-success-soft-foreground"
        >
            <AlertDescription class="text-success-soft-foreground">{{ success }}</AlertDescription>
        </Alert>
        <Alert
            v-if="error"
            class="border-destructive bg-destructive-soft text-destructive-soft-foreground"
        >
            <AlertDescription class="text-destructive-soft-foreground">{{ error }}</AlertDescription>
        </Alert>
        <Alert
            v-if="hasErrors"
            class="border-destructive bg-destructive-soft text-destructive-soft-foreground"
        >
            <AlertDescription class="text-destructive-soft-foreground">{{ props.errorsSummary }}</AlertDescription>
        </Alert>
    </div>
</template>
