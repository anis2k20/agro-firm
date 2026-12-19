<script setup lang="ts">
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import FlashBanner from '@/components/app/FlashBanner.vue';
import type { AppPageProps } from '@/types';

const page = usePage<AppPageProps>();
const appName = computed(() => page.props.appName || 'Agro Farm');
</script>

<template>
    <div class="flex min-h-screen items-center justify-center bg-background px-4 py-12">
        <main class="w-full max-w-md">
            <div class="mb-6 text-center">
                <img src="/favicon.ico" alt="" width="40" height="40" class="mx-auto h-10 w-10" />
                <h1 class="mt-3 text-xl font-semibold text-foreground">{{ appName }}</h1>
            </div>

            <div class="rounded-xl border border-border bg-card p-6 shadow-sm">
                <FlashBanner />
                <slot />
            </div>
        </main>
    </div>
</template>
