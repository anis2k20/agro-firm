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

interface FarmSummary {
    revenue: string;
    purchase: string;
    transport: string;
    feeding: string;
    treatment: string;
    direct: string;
    shared: string;
    unallocated: string;
    total_shared: string;
    total_cost: string;
    investment: string;
    revenue_so_far: string;
    profit: string;
    is_loss: boolean;
}

interface FarmCash {
    collections: string;
    cash_refunds: string;
    purchases_paid: string;
    expenses: string;
    spending: string;
    net: string;
}

interface FarmRow {
    id: number;
    code: string;
    status_label: string;
    revenue: string;
    total_cost: string;
    profit: string | null;
    is_final: boolean;
    invested_so_far: string | null;
    revenue_so_far: string | null;
    show_url?: string;
}

interface FarmGroup {
    value: string;
    label: string;
    rows: FarmRow[];
    totals: {
        revenue: string;
        total_cost: string;
        profit: string;
        invested: string;
        revenue_so_far: string;
    };
}

interface SummaryItem {
    label: string;
    value: string;
    strong?: boolean;
    loss?: boolean;
}

const props = defineProps<{
    title: string;
    subtitle: string;
    filters: ReportFilterValues;
    fields: string[];
    options: ReportFilterOptions;
    report: { summary: FarmSummary; cash: FarmCash; groups: FarmGroup[] };
    urls: ReportUrls;
    labels: {
        filters: ReportFilterLabels;
        summary_title: string;
        cash_title: string;
        total: string;
        empty: string;
        loss: string;
        summary_fields: {
            revenue: string;
            purchase: string;
            transport: string;
            feeding: string;
            treatment: string;
            direct: string;
            shared_allocated: string;
            shared_unallocated: string;
            total_shared: string;
            total_cost: string;
            investment: string;
            revenue_so_far: string;
            profit_label: string;
        };
        cash_fields: {
            collections: string;
            cash_refunds: string;
            purchases_paid: string;
            expenses: string;
            spending: string;
            net_cash_flow: string;
        };
        fields: Record<string, string>;
    };
}>();

const summaryItems = computed<SummaryItem[]>(() => {
    const summary = props.report.summary;
    const labels = props.labels.summary_fields;

    return [
        { label: labels.revenue, value: summary.revenue },
        { label: labels.purchase, value: summary.purchase },
        { label: labels.transport, value: summary.transport },
        { label: labels.feeding, value: summary.feeding },
        { label: labels.treatment, value: summary.treatment },
        { label: labels.direct, value: summary.direct },
        { label: labels.shared_allocated, value: summary.shared },
        { label: labels.shared_unallocated, value: summary.unallocated },
        { label: labels.total_shared, value: summary.total_shared },
        { label: labels.total_cost, value: summary.total_cost, strong: true },
        { label: labels.investment, value: summary.investment },
        { label: labels.revenue_so_far, value: summary.revenue_so_far },
        { label: labels.profit_label, value: summary.profit, strong: true, loss: summary.is_loss },
    ];
});

const cashItems = computed<SummaryItem[]>(() => {
    const cash = props.report.cash;
    const labels = props.labels.cash_fields;

    return [
        { label: labels.collections, value: cash.collections },
        { label: labels.cash_refunds, value: cash.cash_refunds },
        { label: labels.purchases_paid, value: cash.purchases_paid },
        { label: labels.expenses, value: cash.expenses },
        { label: labels.spending, value: cash.spending },
        { label: labels.net_cash_flow, value: cash.net, strong: true },
    ];
});

const groupColumns = computed<TableColumn[]>(() => [
    { key: 'code', label: props.labels.fields.code },
    { key: 'status_label', label: props.labels.fields.status },
    { key: 'revenue', label: props.labels.fields.revenue },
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

    <ShadCard as="section" class="mb-4 rounded-xl border border-border bg-card p-5 shadow-sm block ring-0 gap-0 overflow-visible">
        <h2 class="mb-4 text-lg font-semibold text-foreground">{{ labels.summary_title }}</h2>
        <dl class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div v-for="item in summaryItems" :key="item.label">
                <dt class="text-sm text-muted-foreground">{{ item.label }}</dt>
                <dd class="mt-1 text-base text-foreground">
                    <strong v-if="item.strong">{{ item.value }}</strong>
                    <template v-else>{{ item.value }}</template>
                    <span
                        v-if="item.loss"
                        class="ml-1 inline-flex items-center rounded-full bg-warning-soft px-2 py-0.5 text-xs font-medium text-warning-soft-foreground"
                    >
                        {{ labels.loss }}
                    </span>
                </dd>
            </div>
        </dl>
    </ShadCard>

    <ShadCard as="section" class="mb-4 rounded-xl border border-border bg-card p-5 shadow-sm block ring-0 gap-0 overflow-visible">
        <h2 class="mb-4 text-lg font-semibold text-foreground">{{ labels.cash_title }}</h2>
        <dl class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div v-for="item in cashItems" :key="item.label">
                <dt class="text-sm text-muted-foreground">{{ item.label }}</dt>
                <dd class="mt-1 text-base text-foreground">
                    <strong v-if="item.strong">{{ item.value }}</strong>
                    <template v-else>{{ item.value }}</template>
                </dd>
            </div>
        </dl>
    </ShadCard>

    <template v-if="report.groups.length > 0">
        <section v-for="group in report.groups" :key="group.value" class="mb-4">
            <h2 class="mb-3 text-lg font-semibold text-foreground">{{ group.label }}</h2>

            <DataTable :columns="groupColumns" :rows="group.rows" :empty="labels.empty" row-key="id">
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
                            {{ labels.total }}
                        </th>
                        <td class="px-4 py-3 text-foreground">{{ group.totals.revenue }}</td>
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
