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

interface UsageRow {
    item_id: number;
    name: string;
    type: string;
    type_label: string;
    unit_label: string;
    quantity: string;
    total_cost?: string;
}

interface UsageTotals {
    quantity: string;
    total_cost?: string;
}

const props = defineProps<{
    title: string;
    subtitle: string;
    filters: ReportFilterValues;
    fields: string[];
    options: ReportFilterOptions;
    report: {
        include_costs: boolean;
        rows: UsageRow[];
        totals: UsageTotals;
    };
    urls: ReportUrls;
    labels: {
        filters: ReportFilterLabels;
        total: string;
        empty: string;
        fields: Record<string, string>;
    };
}>();

const columns = computed<TableColumn[]>(() => {
    const result: TableColumn[] = [
        { key: 'name', label: props.labels.fields.item },
        { key: 'type_label', label: props.labels.fields.type },
        { key: 'unit_label', label: props.labels.fields.unit },
        { key: 'quantity', label: props.labels.fields.quantity },
    ];

    if (props.report.include_costs) {
        result.push({ key: 'total_cost', label: props.labels.fields.total_cost ?? '' });
    }

    return result;
});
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

    <DataTable :columns="columns" :rows="report.rows" :empty="labels.empty" row-key="item_id">
        <template #footer>
            <tr v-if="report.rows.length > 0">
                <th colspan="3" class="px-4 py-3 text-left font-medium text-foreground">
                    {{ labels.total }}
                </th>
                <td class="px-4 py-3 text-foreground">{{ report.totals.quantity }}</td>
                <td v-if="report.include_costs" class="px-4 py-3 text-foreground">
                    {{ report.totals.total_cost }}
                </td>
            </tr>
        </template>
    </DataTable>
</template>
