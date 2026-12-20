<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import Button from '@/components/ui/button/Button.vue';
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
            <Button
                v-if="paginator.prev_page_url"
                as-child
                variant="outline"
                size="sm"
            >
                <Link
                    :href="paginator.prev_page_url"
                    :preserve-state="true"
                    preserve-scroll
                >
                    {{ previousLabel }}
                </Link>
            </Button>
            <Button
                v-else
                variant="outline"
                size="sm"
                disabled
            >
                {{ previousLabel }}
            </Button>

            <span class="text-sm text-muted-foreground">
                Page {{ paginator.current_page }} of {{ paginator.last_page }}
            </span>

            <Button
                v-if="paginator.next_page_url"
                as-child
                variant="outline"
                size="sm"
            >
                <Link
                    :href="paginator.next_page_url"
                    :preserve-state="true"
                    preserve-scroll
                >
                    {{ nextLabel }}
                </Link>
            </Button>
            <Button
                v-else
                variant="outline"
                size="sm"
                disabled
            >
                {{ nextLabel }}
            </Button>
        </div>
    </nav>
</template>
