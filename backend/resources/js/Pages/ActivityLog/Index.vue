<script setup lang="ts">
import { computed } from 'vue';
import { Head } from '@inertiajs/vue3';
import AdminLayout from '@/layouts/AdminLayout.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import DataTable from '@/components/app/DataTable.vue';
import Pagination from '@/components/app/Pagination.vue';
import type { Paginator, TableColumn } from '@/types';

defineOptions({ layout: AdminLayout });

interface ActivityRow {
    id: number;
    date: string | null;
    event: string | null;
    actor: string | null;
    subject_type: string | null;
    subject_id: number | null;
    ip_address: string | null;
    old_values: Record<string, unknown>;
    new_values: Record<string, unknown>;
}

const props = defineProps<{
    title: string;
    records: Paginator<ActivityRow>;
    labels: Record<string, string>;
}>();

const columns = computed<TableColumn[]>(() => [
    { key: 'date', label: props.labels.date },
    { key: 'event', label: props.labels.event },
    { key: 'actor', label: props.labels.actor },
    { key: 'subject', label: props.labels.subject },
    { key: 'ip_address', label: props.labels.ip },
    { key: 'changes', label: props.labels.changes },
]);

function actor(row: ActivityRow): string {
    return row.actor ?? props.labels.system;
}

function subject(row: ActivityRow): string {
    if (!row.subject_type) {
        return '—';
    }

    return row.subject_id !== null ? `${row.subject_type} #${row.subject_id}` : row.subject_type;
}

function hasValues(values: Record<string, unknown>): boolean {
    return Object.keys(values).length > 0;
}

function pretty(values: Record<string, unknown>): string {
    return JSON.stringify(values, null, 2);
}
</script>

<template>
    <Head :title="title" />
    <PageHeader :title="title" />

    <DataTable :columns="columns" :rows="records.data" :empty="labels.no_entries">
        <template #cell-event="{ row }">
            <code class="rounded bg-muted px-1.5 py-0.5 text-xs text-foreground">{{ row.event }}</code>
        </template>
        <template #cell-actor="{ row }">
            {{ actor(row) }}
        </template>
        <template #cell-subject="{ row }">
            {{ subject(row) }}
        </template>
        <template #cell-ip_address="{ row }">
            {{ row.ip_address ?? '—' }}
        </template>
        <template #cell-changes="{ row }">
            <details>
                <summary class="cursor-pointer text-sm font-medium text-foreground">{{ labels.changes }}</summary>
                <div class="mt-2 space-y-2">
                    <div v-if="hasValues(row.old_values)">
                        <strong class="block text-xs font-semibold text-foreground">{{ labels.old }}</strong>
                        <pre class="mt-1 overflow-x-auto rounded bg-muted p-2 text-xs text-foreground">{{ pretty(row.old_values) }}</pre>
                    </div>
                    <div v-if="hasValues(row.new_values)">
                        <strong class="block text-xs font-semibold text-foreground">{{ labels.new }}</strong>
                        <pre class="mt-1 overflow-x-auto rounded bg-muted p-2 text-xs text-foreground">{{ pretty(row.new_values) }}</pre>
                    </div>
                </div>
            </details>
        </template>
    </DataTable>

    <div class="mt-4">
        <Pagination :paginator="records" :previous-label="labels.previous" :next-label="labels.next" />
    </div>
</template>
