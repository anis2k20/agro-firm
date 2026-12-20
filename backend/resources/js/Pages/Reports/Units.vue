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

interface UnitRow {
    id: number;
    code: string;
    sector_label: string;
    status: string;
    status_label: string;
    revenue: string;
    purchase: string;
    transport: string;
    feeding: string;
    treatment: string;
    direct: string;
    shared: string;
    total_cost: string;
    output_qty: string;
    cost_per_unit: string | null;
    profit: string | null;
    is_final: boolean;
    is_loss: boolean;
    invested_so_far: string | null;
    revenue_so_far: string | null;
    show_url?: string;
}

interface UnitTotals {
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

interface UnitReport {
    shared: { total_shared: string; allocated: string; unallocated: string };
    rows: UnitRow[];
    totals: UnitTotals;
}

const props = defineProps<{
    title: string;
    subtitle: string;
    filters: ReportFilterValues;
    fields: string[];
    options: ReportFilterOptions;
    report: UnitReport;
    urls: ReportUrls;
    labels: {
        filters: ReportFilterLabels;
        shared_title: string;
        total_shared: string;
        allocated: string;
        unallocated: string;
        total: string;
        empty: string;
        loss: string;
        fields: Record<string, string>;
    };
}>();

const columns = computed<TableColumn[]>(() => [
    { key: 'code', label: props.labels.fields.code },
    { key: 'sector_label', label: props.labels.fields.sector },
    { key: 'status', label: props.labels.fields.status },
    { key: 'revenue', label: props.labels.fields.revenue },
    { key: 'purchase', label: props.labels.fields.purchase },
    { key: 'transport', label: props.labels.fields.transport },
    { key: 'feeding', label: props.labels.fields.feeding },
    { key: 'treatment', label: props.labels.fields.treatment },
    { key: 'direct', label: props.labels.fields.direct },
    { key: 'shared', label: props.labels.fields.shared },
    { key: 'total_cost', label: props.labels.fields.total_cost },
    { key: 'output_qty', label: props.labels.fields.output_qty },
    { key: 'cost_per_unit', label: props.labels.fields.cost_per_unit },
    { key: 'profit', label: props.labels.fields.profit },
    { key: 'invested_so_far', label: props.labels.fields.invested_so_far },
    { key: 'revenue_so_far', label: props.labels.fields.revenue_so_far },
]);

const sharedItems = computed(() => [
    { label: props.labels.total_shared, value: props.report.shared.total_shared },
    { label: props.labels.allocated, value: props.report.shared.allocated },
    { label: props.labels.unallocated, value: props.report.shared.unallocated },
]);

function statusClass(status: string): string {
    return ['running', 'partially_sold'].includes(status)
        ? 'bg-success-soft text-success-soft-foreground'
        : 'bg-muted text-muted-foreground';
}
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

    <ShadCard as="section" class="mb-4 rounded-xl border border-border bg-card p-5 shadow-sm block ring-0 gap-0 overflow-visible">
        <h2 class="mb-4 text-lg font-semibold text-foreground">{{ labels.shared_title }}</h2>
        <dl class="grid gap-4 sm:grid-cols-3">
            <div v-for="item in sharedItems" :key="item.label">
                <dt class="text-sm text-muted-foreground">{{ item.label }}</dt>
                <dd class="mt-1 text-base font-medium text-foreground">{{ item.value }}</dd>
            </div>
        </dl>
    </ShadCard>

    <DataTable
        :columns="columns"
        :rows="report.rows"
        :empty="labels.empty"
        row-key="id"
    >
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
        <template #cell-status="{ row }">
            <span
                class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium"
                :class="statusClass(row.status)"
            >
                {{ row.status_label }}
            </span>
        </template>
        <template #cell-cost_per_unit="{ row }">
            {{ row.cost_per_unit ?? '—' }}
        </template>
        <template #cell-profit="{ row }">
            <template v-if="row.is_final">
                {{ row.profit }}
                <span
                    v-if="row.is_loss"
                    class="ml-1 inline-flex items-center rounded-full bg-warning-soft px-2 py-0.5 text-xs font-medium text-warning-soft-foreground"
                >
                    {{ labels.loss }}
                </span>
            </template>
            <template v-else>—</template>
        </template>
        <template #cell-invested_so_far="{ row }">
            {{ row.is_final ? '—' : (row.invested_so_far ?? '—') }}
        </template>
        <template #cell-revenue_so_far="{ row }">
            {{ row.is_final ? '—' : (row.revenue_so_far ?? '—') }}
        </template>

        <template #footer>
            <tr v-if="report.rows.length > 0">
                <th colspan="3" class="px-4 py-3 text-left font-medium text-foreground">
                    {{ labels.total }}
                </th>
                <td class="px-4 py-3 text-foreground">{{ report.totals.revenue }}</td>
                <td class="px-4 py-3 text-foreground">{{ report.totals.purchase }}</td>
                <td class="px-4 py-3 text-foreground">{{ report.totals.transport }}</td>
                <td class="px-4 py-3 text-foreground">{{ report.totals.feeding }}</td>
                <td class="px-4 py-3 text-foreground">{{ report.totals.treatment }}</td>
                <td class="px-4 py-3 text-foreground">{{ report.totals.direct }}</td>
                <td class="px-4 py-3 text-foreground">{{ report.totals.shared }}</td>
                <td class="px-4 py-3 text-foreground">{{ report.totals.total_cost }}</td>
                <td class="px-4 py-3 text-foreground">{{ report.totals.output_qty }}</td>
                <td class="px-4 py-3 text-foreground">—</td>
                <td class="px-4 py-3 text-foreground">{{ report.totals.profit }}</td>
                <td class="px-4 py-3 text-foreground">{{ report.totals.invested }}</td>
                <td class="px-4 py-3 text-foreground">{{ report.totals.revenue_so_far }}</td>
            </tr>
        </template>
    </DataTable>
</template>
