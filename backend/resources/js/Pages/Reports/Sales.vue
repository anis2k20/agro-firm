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

interface SalesRow {
    id: number;
    invoice_no: string;
    sold_on: string | null;
    customer_name: string | null;
    status: string;
    status_label: string;
    subtotal: string;
    discount_total: string;
    total: string;
    returns_total: string;
    current_due: string | null;
    show_url?: string;
}

interface SalesTotals {
    completed_count: number;
    cancelled_count: number;
    subtotal: string;
    discount_total: string;
    total: string;
    returns_total: string;
    current_due: string;
}

const props = defineProps<{
    title: string;
    subtitle: string;
    filters: ReportFilterValues;
    fields: string[];
    options: ReportFilterOptions;
    report: { rows: SalesRow[]; totals: SalesTotals };
    urls: ReportUrls;
    labels: {
        filters: ReportFilterLabels;
        total: string;
        totals_label: string;
        empty: string;
        walk_in: string;
        summary: {
            completed_count: string;
            cancelled_count: string;
            total: string;
            returns_total: string;
            current_due: string;
        };
        fields: Record<string, string>;
    };
}>();

const columns = computed<TableColumn[]>(() => [
    { key: 'invoice_no', label: props.labels.fields.invoice_no },
    { key: 'sold_on', label: props.labels.fields.sold_on },
    { key: 'customer_name', label: props.labels.fields.customer },
    { key: 'status', label: props.labels.fields.status },
    { key: 'subtotal', label: props.labels.fields.subtotal },
    { key: 'discount_total', label: props.labels.fields.discount_total },
    { key: 'total', label: props.labels.fields.total },
    { key: 'returns_total', label: props.labels.fields.returns_total },
    { key: 'current_due', label: props.labels.fields.current_due },
]);

const summaryItems = computed(() => {
    const totals = props.report.totals;
    const labels = props.labels.summary;

    return [
        { label: labels.completed_count, value: String(totals.completed_count), strong: false },
        { label: labels.cancelled_count, value: String(totals.cancelled_count), strong: false },
        { label: labels.total, value: totals.total, strong: true },
        { label: labels.returns_total, value: totals.returns_total, strong: false },
        { label: labels.current_due, value: totals.current_due, strong: false },
    ];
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

    <ShadCard as="section" class="mb-4 rounded-xl border border-border bg-card p-5 shadow-sm block ring-0 gap-0 overflow-visible">
        <dl class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
            <div v-for="item in summaryItems" :key="item.label">
                <dt class="text-sm text-muted-foreground">{{ item.label }}</dt>
                <dd class="mt-1 text-base text-foreground">
                    <strong v-if="item.strong">{{ item.value }}</strong>
                    <template v-else>{{ item.value }}</template>
                </dd>
            </div>
        </dl>
    </ShadCard>

    <DataTable :columns="columns" :rows="report.rows" :empty="labels.empty" row-key="id">
        <template #cell-invoice_no="{ row }">
            <Link
                v-if="row.show_url"
                :href="row.show_url"
                class="font-medium text-primary hover:underline"
            >
                {{ row.invoice_no }}
            </Link>
            <span v-else>{{ row.invoice_no }}</span>
        </template>
        <template #cell-sold_on="{ row }">
            {{ row.sold_on ?? '—' }}
        </template>
        <template #cell-customer_name="{ row }">
            {{ row.customer_name ?? labels.walk_in }}
        </template>
        <template #cell-status="{ row }">
            <span
                class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium"
                :class="
                    row.status === 'completed'
                        ? 'bg-success-soft text-success-soft-foreground'
                        : 'bg-muted text-muted-foreground'
                "
            >
                {{ row.status_label }}
            </span>
        </template>
        <template #cell-current_due="{ row }">
            {{ row.current_due ?? '—' }}
        </template>

        <template #footer>
            <tr v-if="report.rows.length > 0">
                <th colspan="4" class="px-4 py-3 text-left font-medium text-foreground">
                    {{ labels.totals_label }}
                </th>
                <td class="px-4 py-3 text-foreground">{{ report.totals.subtotal }}</td>
                <td class="px-4 py-3 text-foreground">{{ report.totals.discount_total }}</td>
                <td class="px-4 py-3 text-foreground">{{ report.totals.total }}</td>
                <td class="px-4 py-3 text-foreground">{{ report.totals.returns_total }}</td>
                <td class="px-4 py-3 text-foreground">{{ report.totals.current_due }}</td>
            </tr>
        </template>
    </DataTable>
</template>
