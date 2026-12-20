<script setup lang="ts">
import ShadCard from '@/components/ui/card/Card.vue';
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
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

interface SectorRow {
    id: number;
    code: string;
    status_label: string;
    revenue: string;
    purchase: string;
    transport: string;
    feeding: string;
    treatment: string;
    direct: string;
    shared: string;
    total_cost: string;
    profit: string | null;
    is_final: boolean;
    invested_so_far: string | null;
    revenue_so_far: string | null;
    show_url?: string;
}

interface SectorTotals {
    revenue: string;
    purchase: string;
    transport: string;
    feeding: string;
    treatment: string;
    direct: string;
    shared: string;
    total_cost: string;
    output_qty: string;
    profit: string;
    invested: string;
    revenue_so_far: string;
}

interface SectorGroup {
    value: string;
    label: string;
    total_label: string;
    rows: SectorRow[];
    totals: SectorTotals;
}

const props = defineProps<{
    title: string;
    subtitle: string;
    filters: ReportFilterValues;
    fields: string[];
    options: ReportFilterOptions;
    report: { groups: SectorGroup[] };
    urls: ReportUrls;
    labels: {
        filters: ReportFilterLabels;
        total: string;
        empty: string;
        fields: Record<string, string>;
    };
}>();

const columns = computed<TableColumn[]>(() => [
    { key: 'code', label: props.labels.fields.code },
    { key: 'status_label', label: props.labels.fields.status },
    { key: 'revenue', label: props.labels.fields.revenue },
    { key: 'purchase', label: props.labels.fields.purchase },
    { key: 'transport', label: props.labels.fields.transport },
    { key: 'feeding', label: props.labels.fields.feeding },
    { key: 'treatment', label: props.labels.fields.treatment },
    { key: 'direct', label: props.labels.fields.direct },
    { key: 'shared', label: props.labels.fields.shared },
    { key: 'total_cost', label: props.labels.fields.total_cost },
    { key: 'profit', label: props.labels.fields.profit },
    { key: 'invested_so_far', label: props.labels.fields.invested_so_far },
    { key: 'revenue_so_far', label: props.labels.fields.revenue_so_far },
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

    <template v-if="report.groups.length > 0">
        <section v-for="group in report.groups" :key="group.value" class="mb-4">
            <h2 class="mb-3 text-lg font-semibold text-foreground">{{ group.label }}</h2>

            <DataTable :columns="columns" :rows="group.rows" :empty="labels.empty" row-key="id">
                <template #cell-code="{ row }">
                    <Link
                        v-if="row.show_url"
                        :href="row.show_url"
                        class="font-medium text-primary hover:underline"
                    >
                        {{ row.code }}
                    </Link>
                    <span v-else>{{ row.code }}</span>
                </template>
                <template #cell-profit="{ row }">
                    {{ row.is_final ? row.profit : '—' }}
                </template>
                <template #cell-invested_so_far="{ row }">
                    {{ row.is_final ? '—' : (row.invested_so_far ?? '—') }}
                </template>
                <template #cell-revenue_so_far="{ row }">
                    {{ row.is_final ? '—' : (row.revenue_so_far ?? '—') }}
                </template>

                <template #footer>
                    <tr>
                        <th colspan="2" class="px-4 py-3 text-left font-medium text-foreground">
                            {{ group.total_label }}
                        </th>
                        <td class="px-4 py-3 text-foreground">{{ group.totals.revenue }}</td>
                        <td class="px-4 py-3 text-foreground">{{ group.totals.purchase }}</td>
                        <td class="px-4 py-3 text-foreground">{{ group.totals.transport }}</td>
                        <td class="px-4 py-3 text-foreground">{{ group.totals.feeding }}</td>
                        <td class="px-4 py-3 text-foreground">{{ group.totals.treatment }}</td>
                        <td class="px-4 py-3 text-foreground">{{ group.totals.direct }}</td>
                        <td class="px-4 py-3 text-foreground">{{ group.totals.shared }}</td>
                        <td class="px-4 py-3 text-foreground">{{ group.totals.total_cost }}</td>
                        <td class="px-4 py-3 text-foreground">{{ group.totals.profit }}</td>
                        <td class="px-4 py-3 text-foreground">{{ group.totals.invested }}</td>
                        <td class="px-4 py-3 text-foreground">{{ group.totals.revenue_so_far }}</td>
                    </tr>
                </template>
            </DataTable>
        </section>
    </template>

    <ShadCard as="div" v-else class="rounded-xl border border-border bg-card p-6 text-center text-muted-foreground block ring-0 gap-0 overflow-visible">
        {{ labels.empty }}
    </ShadCard>
</template>
