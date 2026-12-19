<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import type { Paginator } from '@/types';

withDefaults(
    defineProps<{
        paginator: Paginator<unknown>;
        previousLabel?: string;
        nextLabel?: string;
    }>(),
    {
        previousLabel: 'Previous',
        nextLabel: 'Next',
    },
);
</script>

<template>
    <nav v-if="paginator.last_page > 1" class="flex flex-wrap items-center justify-between gap-3" aria-label="Pagination">
        <p class="text-sm text-muted-foreground">
            {{ paginator.from ?? 0 }}–{{ paginator.to ?? 0 }} of {{ paginator.total }}
        </p>

        <div class="flex items-center gap-2">
            <Link
                v-if="paginator.prev_page_url"
                :href="paginator.prev_page_url"
                :preserve-state="true"
                preserve-scroll
                class="rounded-lg border border-border bg-card px-3 py-1.5 text-sm font-medium text-foreground hover:bg-accent"
            >
                {{ previousLabel }}
            </Link>
            <span
                v-else
                class="rounded-lg border border-border bg-muted px-3 py-1.5 text-sm text-muted-foreground"
            >
                {{ previousLabel }}
            </span>

            <span class="text-sm text-muted-foreground">
                Page {{ paginator.current_page }} of {{ paginator.last_page }}
            </span>

            <Link
                v-if="paginator.next_page_url"
                :href="paginator.next_page_url"
                :preserve-state="true"
                preserve-scroll
                class="rounded-lg border border-border bg-card px-3 py-1.5 text-sm font-medium text-foreground hover:bg-accent"
            >
                {{ nextLabel }}
            </Link>
            <span
                v-else
                class="rounded-lg border border-border bg-muted px-3 py-1.5 text-sm text-muted-foreground"
            >
                {{ nextLabel }}
            </span>
        </div>
    </nav>
</template>
