<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AdminLayout from '@/layouts/AdminLayout.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import DataTable from '@/components/app/DataTable.vue';
import Pagination from '@/components/app/Pagination.vue';
import RowVoidForm from '@/components/app/RowVoidForm.vue';
import type { Paginator, TableColumn } from '@/types';

defineOptions({ layout: AdminLayout });

interface ExpenseAllocationRow {
    sector: string | null;
    sector_label: string | null;
    percent: string;
    amount: string;
}

interface ExpenseRow {
    id: number;
    expense_date: string | null;
    category: string | null;
    category_label: string | null;
    amount: string;
    description: string;
    is_shared: boolean;
    allocated_total: string;
    unallocated: string;
    allocations: ExpenseAllocationRow[];
    livestock_unit_code: string | null;
    unit_show_url: string | null;
    is_voided: boolean;
    void_reason: string | null;
    voided_at: string | null;
    void_url?: string;
}

const props = defineProps<{
    title: string;
    hint: string;
    records: Paginator<ExpenseRow>;
    can: { manage: boolean; void: boolean };
    urls: { index: string; create: string };
    labels: {
        new: string;
        empty: string;
        actions: string;
        active: string;
        cancel: string;
        previous: string;
        next: string;
        expense_date: string;
        category: string;
        amount: string;
        description: string;
        livestock_unit: string;
        shared: string;
        direct: string;
        allocated_total: string;
        unallocated: string;
        status: string;
        voided: string;
        void_reason: string;
        void_action: string;
    };
}>();

const columns = computed<TableColumn[]>(() => {
    const result: TableColumn[] = [
        { key: 'expense_date', label: props.labels.expense_date },
        { key: 'category_label', label: props.labels.category },
        { key: 'amount', label: props.labels.amount },
        { key: 'description', label: props.labels.description },
        { key: 'livestock_unit_code', label: props.labels.livestock_unit },
        { key: 'status', label: props.labels.status },
    ];

    if (props.can.void) {
        result.push({ key: 'actions', label: props.labels.actions });
    }

    return result;
});
</script>

<template>
    <Head :title="title" />
    <PageHeader :title="title">
        <template #actions>
            <Link
                v-if="can.manage"
                :href="urls.create"
                class="inline-flex items-center justify-center rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-primary-foreground shadow-sm transition-colors hover:bg-primary/90"
            >
                {{ labels.new }}
            </Link>
        </template>
    </PageHeader>

    <p class="-mt-3 mb-4 text-sm text-muted-foreground">{{ hint }}</p>

    <DataTable :columns="columns" :rows="records.data" :empty="labels.empty">
        <template #cell-category_label="{ row }">
            {{ row.category_label ?? '—' }}
        </template>
        <template #cell-livestock_unit_code="{ row }">
            <template v-if="row.is_shared">
                <span
                    class="inline-flex items-center rounded-full bg-warning-soft px-2 py-0.5 text-xs font-medium text-warning-soft-foreground"
                >
                    {{ labels.shared }}
                </span>
                <div class="text-xs text-muted-foreground">
                    {{ labels.allocated_total }} {{ row.allocated_total }}
                </div>
                <div class="text-xs text-muted-foreground">
                    {{ labels.unallocated }} {{ row.unallocated }}
                </div>
                <div
                    v-for="allocation in row.allocations"
                    :key="allocation.sector ?? ''"
                    class="text-xs text-muted-foreground"
                >
                    {{ allocation.sector_label }}: {{ allocation.percent }}% ({{ allocation.amount }})
                </div>
            </template>
            <template v-else>
                <span
                    class="inline-flex items-center rounded-full bg-muted px-2 py-0.5 text-xs font-medium text-muted-foreground"
                >
                    {{ labels.direct }}
                </span>
                <div v-if="row.livestock_unit_code">
                    <Link
                        v-if="row.unit_show_url"
                        :href="row.unit_show_url"
                        class="font-medium text-primary hover:underline"
                    >
                        {{ row.livestock_unit_code }}
                    </Link>
                    <span v-else>{{ row.livestock_unit_code }}</span>
                </div>
            </template>
        </template>
        <template #cell-description="{ row }">
            {{ row.description || '—' }}
        </template>
        <template #cell-status="{ row }">
            <template v-if="row.is_voided">
                <span
                    class="inline-flex items-center rounded-full bg-muted px-2 py-0.5 text-xs font-medium text-muted-foreground"
                >
                    {{ labels.voided }}
                </span>
                <div class="text-xs text-muted-foreground">{{ row.void_reason }}</div>
                <div class="text-xs text-muted-foreground">{{ row.voided_at }}</div>
            </template>
            <span
                v-else
                class="inline-flex items-center rounded-full bg-success-soft px-2 py-0.5 text-xs font-medium text-success-soft-foreground"
            >
                {{ labels.active }}
            </span>
        </template>
        <template #cell-actions="{ row }">
            <RowVoidForm
                v-if="row.void_url"
                :url="row.void_url"
                :placeholder="labels.void_reason"
                :action-label="labels.void_action"
                :confirm-title="labels.void_action"
                :confirm-message="labels.void_reason"
                :cancel-label="labels.cancel"
                :minlength="3"
            />
        </template>
    </DataTable>

    <div class="mt-4">
        <Pagination :paginator="records" :previous-label="labels.previous" :next-label="labels.next" />
    </div>
</template>
