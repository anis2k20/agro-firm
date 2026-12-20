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

interface MortalityRow {
    id: number;
    code: string;
    sector_label: string;
    status_label: string;
    initial: string;
    purchased: string;
    born: string;
    deaths: string;
    denominator: string;
    rate: string | null;
}

interface MortalityTotals {
    initial: string;
    purchased: string;
    born: string;
    deaths: string;
    denominator: string;
    rate: string | null;
}

const props = defineProps<{
    title: string;
    subtitle: string;
    filters: ReportFilterValues;
    fields: string[];
    options: ReportFilterOptions;
    report: { rows: MortalityRow[]; totals: MortalityTotals };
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
    { key: 'initial', label: props.labels.fields.initial },
    { key: 'purchased', label: props.labels.fields.purchased },
    { key: 'born', label: props.labels.fields.born },
    { key: 'deaths', label: props.labels.fields.deaths },
    { key: 'denominator', label: props.labels.fields.denominator },
    { key: 'rate', label: props.labels.fields.rate },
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
        <template #cell-rate="{ row }">
            {{ row.rate ?? '—' }}
        </template>

        <template #footer>
            <tr v-if="report.rows.length > 0">
                <th colspan="3" class="px-4 py-3 text-left font-medium text-foreground">
                    {{ labels.total }}
                </th>
                <td class="px-4 py-3 text-foreground">{{ report.totals.initial }}</td>
                <td class="px-4 py-3 text-foreground">{{ report.totals.purchased }}</td>
                <td class="px-4 py-3 text-foreground">{{ report.totals.born }}</td>
                <td class="px-4 py-3 text-foreground">{{ report.totals.deaths }}</td>
                <td class="px-4 py-3 text-foreground">{{ report.totals.denominator }}</td>
                <td class="px-4 py-3 text-foreground">{{ report.totals.rate ?? '—' }}</td>
            </tr>
        </template>
    </DataTable>
</template>
