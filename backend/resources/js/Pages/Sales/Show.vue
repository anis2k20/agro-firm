<script setup lang="ts">
import ShadButton from '@/components/ui/button/Button.vue';
import ShadCard from '@/components/ui/card/Card.vue';
import ShadTable from '@/components/ui/table/Table.vue';
import ShadTableBody from '@/components/ui/table/TableBody.vue';
import ShadTableCell from '@/components/ui/table/TableCell.vue';
import ShadTableHead from '@/components/ui/table/TableHead.vue';
import ShadTableHeader from '@/components/ui/table/TableHeader.vue';
import ShadTableRow from '@/components/ui/table/TableRow.vue';
import { computed, ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/layouts/AdminLayout.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import TextInput from '@/components/app/TextInput.vue';
import ConfirmDialog from '@/components/app/ConfirmDialog.vue';
import DataTable from '@/components/app/DataTable.vue';
import type { TableColumn } from '@/types';

defineOptions({ layout: AdminLayout });

interface AllocationRow {
    quantity: string;
    unit_code: string | null;
    revenue: string;
}

interface SaleItemRow {
    id: number;
    product_name: string;
    base_unit_label: string | null;
    entered_unit: string;
    entered_qty: string;
    base_qty: string;
    unit_price: string;
    line_discount_type: string;
    line_discount_type_label: string;
    line_discount_value: string;
    line_total: string;
    net_total: string;
    allocations: AllocationRow[];
}

interface PaymentRow {
    id: number;
    method: string;
    method_label: string;
    amount: string;
    paid_on: string | null;
    reference: string | null;
    voucher_code: string | null;
    voucher_show_url?: string;
    is_reversed: boolean;
}

interface ReturnRow {
    return_no: string;
    returned_on: string | null;
    refund_method_label: string;
    total: string;
    reason: string;
    voucher_code: string | null;
    voucher_show_url?: string;
}

interface SaleDetail {
    id: number;
    invoice_no: string;
    sold_on: string | null;
    customer_name: string | null;
    customer_phone: string | null;
    created_by_name: string | null;
    status: string;
    status_label: string;
    is_cancelled: boolean;
    cancelled_at: string | null;
    cancel_reason: string | null;
    notes: string | null;
    withdrawal_overridden: boolean;
    items: SaleItemRow[];
    payments: PaymentRow[];
    returns: ReturnRow[];
    totals: {
        subtotal: string;
        discount_type: string;
        discount_type_label: string;
        discount_value: string;
        discount_total: string;
        total: string;
        paid_total: string;
        due_amount: string;
    };
}

const props = defineProps<{
    title: string;
    sale: SaleDetail;
    can: { print: boolean; cancel: boolean; return: boolean };
    urls: {
        index: string;
        return_create?: string;
        print_a4?: string;
        print_thermal?: string;
        pdf_a4?: string;
        pdf_thermal?: string;
        cancel?: string;
    };
    labels: Record<string, string>;
}>();

const itemColumns = computed<TableColumn[]>(() => [
    { key: 'line', label: props.labels.line },
    { key: 'product_name', label: props.labels.product },
    { key: 'quantity', label: props.labels.quantity },
    { key: 'unit_price', label: props.labels.unit_price },
    { key: 'line_discount_type', label: props.labels.line_discount },
    { key: 'line_total', label: props.labels.line_total },
    { key: 'net_total', label: props.labels.net_total },
    { key: 'allocations', label: props.labels.allocations },
]);

const paymentColumns = computed<TableColumn[]>(() => [
    { key: 'method_label', label: props.labels.payment_method },
    { key: 'amount', label: props.labels.payment_amount },
    { key: 'paid_on', label: props.labels.paid_on },
    { key: 'reference', label: props.labels.reference },
    { key: 'is_reversed', label: props.labels.status },
]);

const returnColumns = computed<TableColumn[]>(() => [
    { key: 'return_no', label: props.labels.return_no },
    { key: 'returned_on', label: props.labels.returned_on },
    { key: 'refund_method_label', label: props.labels.refund_method },
    { key: 'total', label: props.labels.return_total },
    { key: 'reason', label: props.labels.reason },
    { key: 'voucher_code', label: props.labels.voucher },
]);

const cancelForm = useForm({ cancel_reason: '' });
const confirmingCancel = ref(false);

const canCancelNow = computed(
    () => props.can.cancel && !props.sale.is_cancelled && typeof props.urls.cancel === 'string',
);
const canReturnNow = computed(
    () => props.can.return && !props.sale.is_cancelled && typeof props.urls.return_create === 'string',
);

function askCancel(): void {
    confirmingCancel.value = true;
}

function confirmCancel(): void {
    if (!props.urls.cancel) {
        return;
    }

    cancelForm.post(props.urls.cancel, {
        preserveScroll: true,
        onSuccess: () => {
            confirmingCancel.value = false;
        },
        onError: () => {
            confirmingCancel.value = false;
        },
    });
}
</script>

<template>
    <Head :title="title" />
    <PageHeader :title="title">
        <template #actions>
            <Link
                v-if="canReturnNow && urls.return_create"
                :href="urls.return_create"
                class="rounded-lg bg-primary px-3 py-1.5 text-sm font-semibold text-primary-foreground shadow-sm hover:bg-primary/90"
            >
                {{ labels.return_action }}
            </Link>
            <template v-if="can.print">
                <a v-if="urls.print_a4" :href="urls.print_a4" target="_blank" rel="noopener noreferrer" class="rounded-lg border border-border bg-card px-3 py-1.5 text-sm font-medium text-foreground hover:bg-accent">
                    {{ labels.print_a4 }}
                </a>
                <a v-if="urls.print_thermal" :href="urls.print_thermal" target="_blank" rel="noopener noreferrer" class="rounded-lg border border-border bg-card px-3 py-1.5 text-sm font-medium text-foreground hover:bg-accent">
                    {{ labels.print_thermal }}
                </a>
                <a
                    v-if="urls.pdf_a4"
                    :href="urls.pdf_a4"
                    class="rounded-lg border border-border bg-card px-3 py-1.5 text-sm font-medium text-foreground hover:bg-accent"
                >
                    {{ labels.download_pdf_a4 }}
                </a>
                <a
                    v-if="urls.pdf_thermal"
                    :href="urls.pdf_thermal"
                    class="rounded-lg border border-border bg-card px-3 py-1.5 text-sm font-medium text-foreground hover:bg-accent"
                >
                    {{ labels.download_pdf_thermal }}
                </a>
            </template>
            <Link
                :href="urls.index"
                class="rounded-lg border border-border bg-card px-3 py-1.5 text-sm font-medium text-foreground hover:bg-accent"
            >
                {{ labels.back }}
            </Link>
        </template>
    </PageHeader>

    <div class="-mt-2 mb-4 flex flex-wrap items-center gap-2 text-sm text-muted-foreground">
        <span>{{ sale.sold_on ?? '—' }}</span>
        <span>—</span>
        <span>{{ sale.customer_name ?? labels.walk_in }}</span>
        <span
            class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium"
            :class="sale.is_cancelled ? 'bg-muted text-muted-foreground' : 'bg-success-soft text-success-soft-foreground'"
        >
            {{ sale.status_label }}
        </span>
        <span
            v-if="sale.withdrawal_overridden"
            class="inline-flex items-center rounded-full bg-warning-soft px-2 py-0.5 text-xs font-medium text-warning-soft-foreground"
        >
            {{ labels.withdrawal_overridden }}
        </span>
    </div>

    <ShadCard as="section" class="mb-4 rounded-xl border border-border bg-card p-5 shadow-sm block ring-0 gap-0 overflow-visible">
        <h2 class="mb-4 text-base font-semibold text-foreground">{{ labels.header }}</h2>
        <dl class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <dt class="text-xs text-muted-foreground">{{ labels.invoice_no }}</dt>
                <dd class="text-sm text-foreground">{{ sale.invoice_no }}</dd>
            </div>
            <div>
                <dt class="text-xs text-muted-foreground">{{ labels.customer }}</dt>
                <dd class="text-sm text-foreground">{{ sale.customer_name ?? labels.walk_in }}</dd>
            </div>
            <div>
                <dt class="text-xs text-muted-foreground">{{ labels.phone }}</dt>
                <dd class="text-sm text-foreground">{{ sale.customer_phone ?? '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs text-muted-foreground">{{ labels.sold_on }}</dt>
                <dd class="text-sm text-foreground">{{ sale.sold_on ?? '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs text-muted-foreground">{{ labels.created_by }}</dt>
                <dd class="text-sm text-foreground">{{ sale.created_by_name ?? '—' }}</dd>
            </div>
            <template v-if="sale.is_cancelled">
                <div>
                    <dt class="text-xs text-muted-foreground">{{ labels.cancelled_at }}</dt>
                    <dd class="text-sm text-foreground">{{ sale.cancelled_at ?? '—' }}</dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-xs text-muted-foreground">{{ labels.cancel_reason }}</dt>
                    <dd class="text-sm text-foreground">{{ sale.cancel_reason || '—' }}</dd>
                </div>
            </template>
            <div class="sm:col-span-2 lg:col-span-4">
                <dt class="text-xs text-muted-foreground">{{ labels.notes }}</dt>
                <dd class="text-sm text-foreground">{{ sale.notes || '—' }}</dd>
            </div>
        </dl>
    </ShadCard>

    <section class="mb-4">
        <h2 class="mb-2 text-base font-semibold text-foreground">{{ labels.items }}</h2>
        <DataTable :columns="itemColumns" :rows="sale.items" :empty="labels.no_returns">
            <template #cell-line="{ row }">
                {{ sale.items.indexOf(row) + 1 }}
            </template>
            <template #cell-product_name="{ row }">
                {{ row.product_name }}
                <div v-if="row.base_unit_label" class="text-xs text-muted-foreground">{{ row.base_unit_label }}</div>
            </template>
            <template #cell-quantity="{ row }">
                {{ row.entered_qty }} {{ row.entered_unit }}
                <div class="text-xs text-muted-foreground">{{ row.base_qty }} {{ row.base_unit_label }}</div>
            </template>
            <template #cell-unit_price="{ row }">
                {{ row.unit_price }}
            </template>
            <template #cell-line_discount_type="{ row }">
                <template v-if="row.line_discount_type === 'none'">—</template>
                <template v-else>
                    {{ row.line_discount_value }}
                    <div class="text-xs text-muted-foreground">{{ row.line_discount_type_label }}</div>
                </template>
            </template>
            <template #cell-line_total="{ row }">
                {{ row.line_total }}
            </template>
            <template #cell-net_total="{ row }">
                {{ row.net_total }}
            </template>
            <template #cell-allocations="{ row }">
                <template v-if="row.allocations.length === 0">—</template>
                <div v-for="(allocation, index) in row.allocations" :key="index">
                    {{ allocation.quantity }} — {{ allocation.unit_code ?? '—' }}
                    <span class="text-muted-foreground">({{ allocation.revenue }})</span>
                </div>
            </template>
        </DataTable>
    </section>

    <ShadCard as="section" class="mb-4 rounded-xl border border-border bg-card p-5 shadow-sm block ring-0 gap-0 overflow-visible">
        <h2 class="mb-4 text-base font-semibold text-foreground">{{ labels.totals }}</h2>
        <dl class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
            <div>
                <dt class="text-xs text-muted-foreground">{{ labels.subtotal }}</dt>
                <dd class="text-sm text-foreground">{{ sale.totals.subtotal }}</dd>
            </div>
            <div>
                <dt class="text-xs text-muted-foreground">{{ labels.discount_total }}</dt>
                <dd class="text-sm text-foreground">
                    {{ sale.totals.discount_total }}
                    <div v-if="sale.totals.discount_type !== 'none'" class="text-xs text-muted-foreground">
                        {{ sale.totals.discount_type_label }} {{ sale.totals.discount_value }}
                    </div>
                </dd>
            </div>
            <div>
                <dt class="text-xs text-muted-foreground">{{ labels.total }}</dt>
                <dd class="text-sm font-semibold text-foreground">{{ sale.totals.total }}</dd>
            </div>
            <div>
                <dt class="text-xs text-muted-foreground">{{ labels.paid_total }}</dt>
                <dd class="text-sm text-foreground">{{ sale.totals.paid_total }}</dd>
            </div>
            <div>
                <dt class="text-xs text-muted-foreground">{{ labels.due_amount }}</dt>
                <dd class="text-sm text-foreground">{{ sale.totals.due_amount }}</dd>
            </div>
        </dl>
    </ShadCard>

    <section class="mb-4">
        <h2 class="mb-2 text-base font-semibold text-foreground">{{ labels.payments }}</h2>
        <p v-if="sale.payments.length === 0" class="text-sm text-muted-foreground">{{ labels.no_payments }}</p>
        <DataTable v-else :columns="paymentColumns" :rows="sale.payments">
            <template #cell-method_label="{ row }">
                {{ row.method_label }}
            </template>
            <template #cell-amount="{ row }">
                {{ row.amount }}
            </template>
            <template #cell-paid_on="{ row }">
                {{ row.paid_on ?? '—' }}
            </template>
            <template #cell-reference="{ row }">
                <template v-if="row.voucher_code">
                    <Link
                        v-if="row.voucher_show_url"
                        :href="row.voucher_show_url"
                        class="font-medium text-primary hover:underline"
                    >
                        {{ row.voucher_code }}
                    </Link>
                    <template v-else>{{ row.voucher_code }}</template>
                </template>
                <template v-else>{{ row.reference || '—' }}</template>
            </template>
            <template #cell-is_reversed="{ row }">
                <span
                    v-if="row.is_reversed"
                    class="inline-flex items-center rounded-full bg-muted px-2 py-0.5 text-xs font-medium text-muted-foreground"
                >
                    {{ labels.reversed }}
                </span>
                <template v-else>—</template>
            </template>
        </DataTable>
    </section>

    <ShadCard as="section" class="mb-4 rounded-xl border border-border bg-card p-5 shadow-sm block ring-0 gap-0 overflow-visible">
        <h2 class="mb-3 text-base font-semibold text-foreground">{{ labels.returns }}</h2>
        <p v-if="sale.returns.length === 0" class="text-sm text-muted-foreground">{{ labels.no_returns }}</p>
        <div v-else class="overflow-x-auto">
            <ShadTable class="min-w-full divide-y divide-border text-sm">
                <ShadTableHeader class="bg-muted">
                    <ShadTableRow>
                        <ShadTableHead
                            v-for="column in returnColumns"
                            :key="column.key"
                            scope="col"
                            class="px-4 py-3 text-left font-medium text-muted-foreground"
                        >
                            {{ column.label }}
                        </ShadTableHead>
                    </ShadTableRow>
                </ShadTableHeader>
                <ShadTableBody class="divide-y divide-border">
                    <ShadTableRow v-for="ret in sale.returns" :key="ret.return_no">
                        <ShadTableCell class="px-4 py-3 text-foreground">{{ ret.return_no }}</ShadTableCell>
                        <ShadTableCell class="px-4 py-3 text-foreground">{{ ret.returned_on ?? '—' }}</ShadTableCell>
                        <ShadTableCell class="px-4 py-3 text-foreground">{{ ret.refund_method_label }}</ShadTableCell>
                        <ShadTableCell class="px-4 py-3 text-foreground">{{ ret.total }}</ShadTableCell>
                        <ShadTableCell class="px-4 py-3 text-foreground">{{ ret.reason }}</ShadTableCell>
                        <ShadTableCell class="px-4 py-3 text-foreground">
                            <template v-if="ret.voucher_code">
                                <Link
                                    v-if="ret.voucher_show_url"
                                    :href="ret.voucher_show_url"
                                    class="font-medium text-primary hover:underline"
                                >
                                    {{ ret.voucher_code }}
                                </Link>
                                <template v-else>{{ ret.voucher_code }}</template>
                            </template>
                            <template v-else>—</template>
                        </ShadTableCell>
                    </ShadTableRow>
                </ShadTableBody>
            </ShadTable>
        </div>
    </ShadCard>

    <ShadCard as="section" v-if="canCancelNow" class="rounded-xl border border-border bg-card p-5 shadow-sm block ring-0 gap-0 overflow-visible">
        <h2 class="mb-3 text-base font-semibold text-foreground">{{ labels.cancel }}</h2>
        <form class="flex flex-wrap items-start gap-2" novalidate @submit.prevent="askCancel">
            <div class="w-full max-w-sm">
                <label class="sr-only" for="cancel_reason">{{ labels.cancel_reason }}</label>
                <TextInput
                    id="cancel_reason"
                    v-model="cancelForm.cancel_reason"
                    name="cancel_reason"
                    maxlength="200"
                    required
                    :placeholder="labels.cancel_reason"
                    :invalid="Boolean(cancelForm.errors.cancel_reason)"
                />
                <p
                    v-if="cancelForm.errors.cancel_reason"
                    class="mt-1 text-xs font-medium text-destructive"
                    role="alert"
                >
                    {{ cancelForm.errors.cancel_reason }}
                </p>
            </div>
            <ShadButton
                type="submit"
                class="rounded-lg bg-destructive px-3 py-2 text-sm font-medium text-destructive-foreground hover:bg-destructive/90 disabled:opacity-60"
                :disabled="cancelForm.processing"
            >
                {{ labels.cancel_action }}
            </ShadButton>
        </form>

        <ConfirmDialog
            :show="confirmingCancel"
            :title="labels.cancel"
            :message="labels.cancel_confirm"
            :confirm-label="labels.cancel_action"
            :cancel-label="'Cancel'"
            :processing="cancelForm.processing"
            destructive
            @confirm="confirmCancel"
            @cancel="confirmingCancel = false"
        />
    </ShadCard>
</template>
