<script setup lang="ts">
import { computed } from 'vue';
import { Head } from '@inertiajs/vue3';
import AdminLayout from '@/layouts/AdminLayout.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import DataTable from '@/components/app/DataTable.vue';
import ReportFilters from '@/components/app/ReportFilters.vue';
import type { TableColumn } from '@/types';
import type {
    ReportFilterLabels,
    ReportFilterOptions,
    ReportFilterValues,
    ReportUrls,
} from '@/types/reports';

defineOptions({ layout: AdminLayout });

interface StockItem {
    id: number;
    name: string;
    type: string;
    type_label: string;
    unit_label: string;
    quantity: string;
    is_low: boolean;
    average_cost?: string;
}

interface ProductLot {
    product_id: number;
    name: string;
    kind_label: string;
    unit_label: string;
    quantity_remaining: string;
}

const props = defineProps<{
    title: string;
    subtitle: string;
    filters: ReportFilterValues;
    fields: string[];
    options: ReportFilterOptions;
    report: {
        include_costs: boolean;
        low_stock_count: number;
        items: StockItem[];
        product_lots: ProductLot[];
    };
    urls: ReportUrls;
    labels: {
        filters: ReportFilterLabels;
        items_title: string;
        lots_title: string;
        low_stock_count: string;
        empty_items: string;
        empty_lots: string;
        low: string;
        ok: string;
        fields: Record<string, string>;
    };
}>();

const itemColumns = computed<TableColumn[]>(() => {
    const result: TableColumn[] = [
        { key: 'name', label: props.labels.fields.item },
        { key: 'type_label', label: props.labels.fields.type },
        { key: 'unit_label', label: props.labels.fields.unit },
        { key: 'quantity', label: props.labels.fields.quantity },
    ];

    if (props.report.include_costs) {
        result.push({ key: 'average_cost', label: props.labels.fields.average_cost ?? '' });
    }

    result.push({ key: 'is_low', label: props.labels.fields.status });

    return result;
});

const lotColumns = computed<TableColumn[]>(() => [
    { key: 'name', label: props.labels.fields.product },
    { key: 'kind_label', label: props.labels.fields.kind },
    { key: 'unit_label', label: props.labels.fields.unit },
    { key: 'quantity_remaining', label: props.labels.fields.lot_remaining },
]);
</script>

<template>
    <Head :title="title" />
    <PageHeader :title="title" />
    <p class="-mt-3 mb-4 text-sm text-muted-foreground">{{ subtitle }}</p>

    <ReportFilters
        :action="urls.index"
        :export-url="urls.export"
        :filters="filters"
        :fields="fields"
        :options="options"
        :labels="labels.filters"
    />

    <section class="mb-4">
        <h2 class="mb-1 text-lg font-semibold text-foreground">{{ labels.items_title }}</h2>
        <p class="mb-3 text-sm text-muted-foreground">
            {{ labels.low_stock_count }}: {{ report.low_stock_count }}
        </p>

        <DataTable
            :columns="itemColumns"
            :rows="report.items"
            :empty="labels.empty_items"
            row-key="id"
        >
            <template #cell-is_low="{ row }">
                <span
                    class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium"
                    :class="
                        row.is_low
                            ? 'bg-warning-soft text-warning-soft-foreground'
                            : 'bg-success-soft text-success-soft-foreground'
                    "
                >
                    {{ row.is_low ? labels.low : labels.ok }}
                </span>
            </template>
        </DataTable>
    </section>

    <section>
        <h2 class="mb-3 text-lg font-semibold text-foreground">{{ labels.lots_title }}</h2>

        <DataTable
            :columns="lotColumns"
            :rows="report.product_lots"
            :empty="labels.empty_lots"
            row-key="product_id"
        />
    </section>
</template>
