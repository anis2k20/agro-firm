<script setup lang="ts">
import ShadCard from '@/components/ui/card/Card.vue';
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AdminLayout from '@/layouts/AdminLayout.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import DataTable from '@/components/app/DataTable.vue';
import RowVoidForm from '@/components/app/RowVoidForm.vue';
import type { TableColumn } from '@/types';

defineOptions({ layout: AdminLayout });

interface PurchaseDetail {
    id: number;
    purchase_no: string;
    supplier_name: string | null;
    purchased_on: string | null;
    total: string;
    paid_amount: string;
    created_by_name: string | null;
    notes: string | null;
    is_voided: boolean;
    voided_at: string | null;
    voided_by_name: string | null;
    void_reason: string | null;
}

interface PurchaseLine {
    id: number;
    line: number;
    item_name: string | null;
    quantity: string;
    unit_label: string | null;
    unit_price: string;
    line_total: string;
}

const props = defineProps<{
    title: string;
    purchase: PurchaseDetail;
    items: PurchaseLine[];
    can: { void: boolean };
    urls: { index: string; void: string };
    labels: Record<string, string>;
}>();

const columns = computed<TableColumn[]>(() => [
    { key: 'line', label: props.labels.line },
    { key: 'item_name', label: props.labels.item },
    { key: 'quantity', label: props.labels.quantity },
    { key: 'unit_price', label: props.labels.unit_price },
    { key: 'line_total', label: props.labels.line_total },
]);

function display(value: string | null | undefined): string {
    return value === null || value === undefined || value === '' ? '—' : value;
}
</script>

<template>
    <Head :title="title" />
    <PageHeader :title="title">
        <template #actions>
            <Link
                :href="urls.index"
                class="rounded-lg border border-border bg-card px-3 py-1.5 text-sm font-medium text-foreground hover:bg-accent"
            >
                {{ labels.back }}
            </Link>
        </template>
    </PageHeader>

    <div class="-mt-3 mb-5">
        <span
            v-if="purchase.is_voided"
            class="inline-flex items-center rounded-full bg-muted px-2 py-0.5 text-xs font-medium text-muted-foreground"
        >
            {{ labels.voided }}
        </span>
        <span
            v-else
            class="inline-flex items-center rounded-full bg-success-soft px-2 py-0.5 text-xs font-medium text-success-soft-foreground"
        >
            {{ labels.active }}
        </span>
    </div>

    <ShadCard as="section" class="mb-4 rounded-xl border border-border bg-card p-5 shadow-sm block ring-0 gap-0 overflow-visible">
        <h2 class="mb-4 text-lg font-semibold text-foreground">{{ labels.summary }}</h2>
        <dl class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div>
                <dt class="text-xs font-medium text-muted-foreground">{{ labels.supplier }}</dt>
                <dd class="text-sm text-foreground">{{ display(purchase.supplier_name) }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted-foreground">{{ labels.purchased_on }}</dt>
                <dd class="text-sm text-foreground">{{ display(purchase.purchased_on) }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted-foreground">{{ labels.total }}</dt>
                <dd class="text-sm text-foreground">{{ purchase.total }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted-foreground">{{ labels.paid_amount }}</dt>
                <dd class="text-sm text-foreground">{{ purchase.paid_amount }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted-foreground">{{ labels.created_by }}</dt>
                <dd class="text-sm text-foreground">{{ display(purchase.created_by_name) }}</dd>
            </div>
            <div class="sm:col-span-2 lg:col-span-3">
                <dt class="text-xs font-medium text-muted-foreground">{{ labels.notes }}</dt>
                <dd class="text-sm text-foreground">{{ display(purchase.notes) }}</dd>
            </div>
            <template v-if="purchase.is_voided">
                <div>
                    <dt class="text-xs font-medium text-muted-foreground">{{ labels.voided_at }}</dt>
                    <dd class="text-sm text-foreground">{{ display(purchase.voided_at) }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-muted-foreground">{{ labels.voided_by }}</dt>
                    <dd class="text-sm text-foreground">{{ display(purchase.voided_by_name) }}</dd>
                </div>
                <div class="sm:col-span-2 lg:col-span-3">
                    <dt class="text-xs font-medium text-muted-foreground">{{ labels.void_reason }}</dt>
                    <dd class="text-sm text-foreground">{{ display(purchase.void_reason) }}</dd>
                </div>
            </template>
        </dl>
    </ShadCard>

    <ShadCard as="section" class="mb-4 rounded-xl border border-border bg-card p-5 shadow-sm block ring-0 gap-0 overflow-visible">
        <h2 class="mb-4 text-lg font-semibold text-foreground">{{ labels.items }}</h2>

        <p v-if="items.length === 0" class="text-sm text-muted-foreground">{{ labels.no_items }}</p>

        <DataTable v-else :columns="columns" :rows="items">
            <template #cell-quantity="{ row }">
                {{ row.quantity }} {{ row.unit_label ?? '' }}
            </template>
            <template #cell-item_name="{ row }">
                {{ display(row.item_name) }}
            </template>
        </DataTable>
    </ShadCard>

    <ShadCard as="section" v-if="can.void" class="rounded-xl border border-border bg-card p-5 shadow-sm block ring-0 gap-0 overflow-visible">
        <h2 class="text-lg font-semibold text-foreground">{{ labels.void_action }}</h2>
        <p class="mb-3 text-sm text-muted-foreground">{{ labels.void_hint }}</p>

        <RowVoidForm
            :url="urls.void"
            :placeholder="labels.void_reason"
            :action-label="labels.void_action"
            :confirm-title="labels.void_action"
            :confirm-message="labels.void_hint"
            :cancel-label="labels.cancel"
        />
    </ShadCard>
</template>
