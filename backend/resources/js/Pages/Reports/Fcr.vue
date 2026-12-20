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

interface FcrRow {
    id: number;
    code: string;
    sector_label: string;
    status_label: string;
    feed_kg: string;
    initial_biomass: string | null;
    sold_weight: string;
    estimated_biomass: string | null;
    latest_avg_weight: string | null;
    alive_qty: string;
    gain: string | null;
    fcr: string | null;
}

interface FcrTotals {
    feed_kg: string;
    gain: string;
    fcr: string | null;
}

const props = defineProps<{
    title: string;
    subtitle: string;
    filters: ReportFilterValues;
    fields: string[];
    options: ReportFilterOptions;
    report: { rows: FcrRow[]; totals: FcrTotals };
    urls: ReportUrls;
    labels: {
        filters: ReportFilterLabels;
        total: string;
        empty: string;
        fields: Record<string, string>;
    };
}>();

const columns = computed<TableColumn[]>(() => [
    { key: 'code', label: props.labels.fields.unit },
    { key: 'sector_label', label: props.labels.fields.sector },
    { key: 'status_label', label: props.labels.fields.status },
    { key: 'feed_kg', label: props.labels.fields.feed_kg },
    { key: 'initial_biomass', label: props.labels.fields.initial_biomass },
    { key: 'sold_weight', label: props.labels.fields.sold_weight },
    { key: 'estimated_biomass', label: props.labels.fields.estimated_biomass },
    { key: 'latest_avg_weight', label: props.labels.fields.latest_avg_weight },
    { key: 'alive_qty', label: props.labels.fields.alive_qty },
    { key: 'gain', label: props.labels.fields.gain },
    { key: 'fcr', label: props.labels.fields.fcr },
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

    <DataTable :columns="columns" :rows="report.rows" :empty="labels.empty" row-key="id">
        <template #cell-initial_biomass="{ row }">
            {{ row.initial_biomass ?? '—' }}
        </template>
        <template #cell-estimated_biomass="{ row }">
            {{ row.estimated_biomass ?? '—' }}
        </template>
        <template #cell-latest_avg_weight="{ row }">
            {{ row.latest_avg_weight ?? '—' }}
        </template>
        <template #cell-gain="{ row }">
            {{ row.gain ?? '—' }}
        </template>
        <template #cell-fcr="{ row }">
            {{ row.fcr ?? '—' }}
        </template>

        <template #footer>
            <tr v-if="report.rows.length > 0">
                <th colspan="3" class="px-4 py-3 text-left font-medium text-foreground">
                    {{ labels.total }}
                </th>
                <td class="px-4 py-3 text-foreground">{{ report.totals.feed_kg }}</td>
                <td class="px-4 py-3 text-foreground">—</td>
                <td class="px-4 py-3 text-foreground">—</td>
                <td class="px-4 py-3 text-foreground">—</td>
                <td class="px-4 py-3 text-foreground">—</td>
                <td class="px-4 py-3 text-foreground">—</td>
                <td class="px-4 py-3 text-foreground">{{ report.totals.gain }}</td>
                <td class="px-4 py-3 text-foreground">{{ report.totals.fcr ?? '—' }}</td>
            </tr>
        </template>
    </DataTable>
</template>
