<script setup lang="ts">
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { SproutIcon } from '@lucide/vue';
import FlashBanner from '@/components/app/FlashBanner.vue';
import type { AppPageProps } from '@/types';

const page = usePage<AppPageProps>();
const appName = computed(() => page.props.appName || 'Agro Farm');
</script>

<template>
    <div class="flex min-h-screen items-center justify-center bg-background px-4 py-12">
        <main class="w-full max-w-md">
            <div class="mb-6 flex items-center justify-center gap-3">
                <span
                    class="flex size-12 items-center justify-center rounded-xl border border-primary-background/15 bg-primary-background/10">
                    <SproutIcon class="size-7" aria-hidden="true" />
                </span>
                <h1 class="text-xl font-semibold text-foreground">{{ appName }}</h1>
            </div>

            <div class="rounded-xl border border-border bg-card p-6 shadow-sm">
                <FlashBanner />
                <slot />
            </div>
        </main>
    </div>
</template>
