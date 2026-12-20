<script setup lang="ts">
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

interface DuesRow {
    customer_id: number;
    name: string;
    phone: string | null;
    current_due: string;
    open_invoices: number;
    credit_limit?: string;
    period_debit?: string;
    period_credit?: string;
    show_url?: string;
}

interface DuesTotals {
    total_due: string;
    open_invoices: number;
    period_debit?: string;
    period_credit?: string;
}

interface DuesReport {
    include_credit_limit: boolean;
    has_activity: boolean;
    rows: DuesRow[];
    totals: DuesTotals;
}

const props = defineProps<{
    title: string;
    subtitle: string;
    filters: ReportFilterValues;
    fields: string[];
    options: ReportFilterOptions;
    report: DuesReport;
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
        { key: 'name', label: props.labels.fields.customer },
        { key: 'phone', label: props.labels.fields.phone },
        { key: 'current_due', label: props.labels.fields.current_due },
        { key: 'open_invoices', label: props.labels.fields.open_invoices },
    ];

    if (props.report.include_credit_limit) {
        result.push({ key: 'credit_limit', label: props.labels.fields.credit_limit ?? '' });
    }

    if (props.report.has_activity) {
        result.push({ key: 'period_debit', label: props.labels.fields.period_debit ?? '' });
        result.push({ key: 'period_credit', label: props.labels.fields.period_credit ?? '' });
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

    <DataTable :columns="columns" :rows="report.rows" :empty="labels.empty" row-key="customer_id">
        <template #cell-name="{ row }">
            <Link
                v-if="row.show_url"
                :href="row.show_url"
                class="font-medium text-primary hover:underline"
            >
                {{ row.name }}
            </Link>
            <span v-else>{{ row.name }}</span>
        </template>
        <template #cell-phone="{ row }">
            {{ row.phone || '—' }}
        </template>
        <template #cell-current_due="{ row }">
            <strong>{{ row.current_due }}</strong>
        </template>
        <template #cell-credit_limit="{ row }">
            {{ row.credit_limit ?? '—' }}
        </template>
        <template #cell-period_debit="{ row }">
            {{ row.period_debit }}
        </template>
        <template #cell-period_credit="{ row }">
            {{ row.period_credit }}
        </template>

        <template #footer>
            <tr v-if="report.rows.length > 0">
                <th colspan="2" class="px-4 py-3 text-left font-medium text-foreground">
                    {{ labels.total }}
                </th>
                <td class="px-4 py-3 text-foreground">{{ report.totals.total_due }}</td>
                <td class="px-4 py-3 text-foreground">{{ report.totals.open_invoices }}</td>
                <td v-if="report.include_credit_limit" class="px-4 py-3 text-foreground">—</td>
                <td v-if="report.has_activity" class="px-4 py-3 text-foreground">
                    {{ report.totals.period_debit }}
                </td>
                <td v-if="report.has_activity" class="px-4 py-3 text-foreground">
                    {{ report.totals.period_credit }}
                </td>
            </tr>
        </template>
    </DataTable>
</template>
