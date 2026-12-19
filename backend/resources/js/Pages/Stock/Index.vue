<script setup lang="ts">
import { computed } from 'vue';
import { Head } from '@inertiajs/vue3';
import AdminLayout from '@/layouts/AdminLayout.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import DataTable from '@/components/app/DataTable.vue';
import Pagination from '@/components/app/Pagination.vue';
import type { Paginator, TableColumn } from '@/types';

defineOptions({ layout: AdminLayout });

interface StockRow {
    id: number;
    name: string;
    type_label: string;
    unit_label: string;
    quantity: string;
    average_cost?: string;
    reorder_level: string;
    is_low: boolean;
}

const props = defineProps<{
    title: string;
    hint: string;
    records: Paginator<StockRow>;
    can: { see_costs: boolean };
    labels: {
        item: string;
        type: string;
        unit: string;
        quantity: string;
        average_cost?: string;
        reorder_level: string;
        status: string;
        low_stock: string;
        in_stock: string;
        empty: string;
        previous: string;
        next: string;
    };
}>();

const columns = computed<TableColumn[]>(() => {
    const result: TableColumn[] = [
        { key: 'name', label: props.labels.item },
        { key: 'type_label', label: props.labels.type },
        { key: 'unit_label', label: props.labels.unit },
        { key: 'quantity', label: props.labels.quantity },
    ];

    if (props.can.see_costs) {
        result.push({ key: 'average_cost', label: props.labels.average_cost ?? '' });
    }

    result.push(
        { key: 'reorder_level', label: props.labels.reorder_level },
        { key: 'status', label: props.labels.status },
    );

    return result;
});
</script>

<template>
    <Head :title="title" />
    <PageHeader :title="title" />
    <p class="-mt-3 mb-4 text-sm text-muted-foreground">{{ hint }}</p>

    <DataTable :columns="columns" :rows="records.data" :empty="labels.empty">
        <template #cell-status="{ row }">
            <span
                v-if="row.is_low"
                class="inline-flex items-center rounded-full bg-warning-soft px-2 py-0.5 text-xs font-medium text-warning-soft-foreground"
            >
                {{ labels.low_stock }}
            </span>
            <span
                v-else
                class="inline-flex items-center rounded-full bg-success-soft px-2 py-0.5 text-xs font-medium text-success-soft-foreground"
            >
                {{ labels.in_stock }}
            </span>
        </template>
    </DataTable>

    <div class="mt-4">
        <Pagination :paginator="records" :previous-label="labels.previous" :next-label="labels.next" />
    </div>
</template>
