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
import ConfirmDialog from '@/components/app/ConfirmDialog.vue';

defineOptions({ layout: AdminLayout });

interface RedemptionRow {
    sale_invoice_no: string | null;
    sale_url?: string;
    amount: string;
    redeemed_on: string | null;
    reversed_at: string | null;
}

interface VoucherDetail {
    id: number;
    code: string;
    customer_name: string | null;
    customer_url?: string;
    amount: string;
    balance: string;
    issued_on: string | null;
    expires_on: string | null;
    status: string;
    status_label: string;
    source: string;
    source_label: string;
    created_by_name: string | null;
    notes: string | null;
    sale_return?: {
        return_no: string;
        sale_url?: string;
    };
}

const props = defineProps<{
    title: string;
    voucher: VoucherDetail;
    redemptions: RedemptionRow[];
    can: { cancel: boolean };
    urls: { index: string; cancel?: string };
    labels: Record<string, string>;
}>();

const cancelForm = useForm({});
const cancelErrors = computed<Record<string, string | undefined>>(
    () => cancelForm.errors as unknown as Record<string, string | undefined>,
);
const confirmingCancel = ref(false);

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
                :href="urls.index"
                class="rounded-lg border border-border bg-card px-3 py-1.5 text-sm font-medium text-foreground hover:bg-accent"
            >
                {{ labels.back }}
            </Link>
        </template>
    </PageHeader>

    <div class="-mt-3 mb-4 flex flex-wrap items-center gap-2 text-sm">
        <span class="text-muted-foreground">{{ labels.status }}</span>
        <span
            class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium"
            :class="voucher.status === 'active' ? 'bg-success-soft text-success-soft-foreground' : 'bg-muted text-muted-foreground'"
        >
            {{ voucher.status_label }}
        </span>
    </div>

    <ShadCard as="section" class="mb-4 rounded-xl border border-border bg-card p-5 shadow-sm block ring-0 gap-0 overflow-visible">
        <h2 class="mb-4 text-base font-semibold text-foreground">{{ labels.summary }}</h2>
        <dl class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <dt class="text-xs text-muted-foreground">{{ labels.code }}</dt>
                <dd class="text-sm font-semibold text-foreground">{{ voucher.code }}</dd>
            </div>
            <div>
                <dt class="text-xs text-muted-foreground">{{ labels.customer }}</dt>
                <dd class="text-sm text-foreground">
                    <Link
                        v-if="voucher.customer_url"
                        :href="voucher.customer_url"
                        class="font-medium text-primary hover:underline"
                    >
                        {{ voucher.customer_name ?? '—' }}
                    </Link>
                    <template v-else>{{ voucher.customer_name ?? '—' }}</template>
                </dd>
            </div>
            <div>
                <dt class="text-xs text-muted-foreground">{{ labels.amount }}</dt>
                <dd class="text-sm text-foreground">{{ voucher.amount }}</dd>
            </div>
            <div>
                <dt class="text-xs text-muted-foreground">{{ labels.balance }}</dt>
                <dd class="text-sm font-semibold text-foreground">{{ voucher.balance }}</dd>
            </div>
            <div>
                <dt class="text-xs text-muted-foreground">{{ labels.issued_on }}</dt>
                <dd class="text-sm text-foreground">{{ voucher.issued_on ?? '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs text-muted-foreground">{{ labels.expires_on }}</dt>
                <dd class="text-sm text-foreground">{{ voucher.expires_on ?? '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs text-muted-foreground">{{ labels.source }}</dt>
                <dd class="text-sm text-foreground">{{ voucher.source_label }}</dd>
            </div>
            <div>
                <dt class="text-xs text-muted-foreground">{{ labels.created_by }}</dt>
                <dd class="text-sm text-foreground">{{ voucher.created_by_name ?? '—' }}</dd>
            </div>
            <div v-if="voucher.sale_return" class="sm:col-span-2">
                <dt class="text-xs text-muted-foreground">{{ labels.sale_return }}</dt>
                <dd class="text-sm text-foreground">
                    <Link
                        v-if="voucher.sale_return.sale_url"
                        :href="voucher.sale_return.sale_url"
                        class="font-medium text-primary hover:underline"
                    >
                        {{ voucher.sale_return.return_no }}
                    </Link>
                    <template v-else>{{ voucher.sale_return.return_no }}</template>
                </dd>
            </div>
            <div class="sm:col-span-2 lg:col-span-4">
                <dt class="text-xs text-muted-foreground">{{ labels.notes }}</dt>
                <dd class="text-sm text-foreground">{{ voucher.notes || '—' }}</dd>
            </div>
        </dl>
    </ShadCard>

    <ShadCard as="section" class="mb-4 rounded-xl border border-border bg-card p-5 shadow-sm block ring-0 gap-0 overflow-visible">
        <h2 class="mb-3 text-base font-semibold text-foreground">{{ labels.redemptions }}</h2>
        <p v-if="redemptions.length === 0" class="text-sm text-muted-foreground">{{ labels.not_redeemed }}</p>
        <div v-else class="overflow-x-auto">
            <ShadTable class="min-w-full divide-y divide-border text-sm">
                <ShadTableHeader class="bg-muted">
                    <ShadTableRow>
                        <ShadTableHead scope="col" class="px-4 py-3 text-left font-medium text-muted-foreground">
                            {{ labels.sale }}
                        </ShadTableHead>
                        <ShadTableHead scope="col" class="px-4 py-3 text-left font-medium text-muted-foreground">
                            {{ labels.redeemed_amount }}
                        </ShadTableHead>
                        <ShadTableHead scope="col" class="px-4 py-3 text-left font-medium text-muted-foreground">
                            {{ labels.redeemed_on }}
                        </ShadTableHead>
                        <ShadTableHead scope="col" class="px-4 py-3 text-left font-medium text-muted-foreground">
                            {{ labels.reversed_at }}
                        </ShadTableHead>
                    </ShadTableRow>
                </ShadTableHeader>
                <ShadTableBody class="divide-y divide-border">
                    <ShadTableRow v-for="(redemption, index) in redemptions" :key="index">
                        <ShadTableCell class="px-4 py-3 text-foreground">
                            <Link
                                v-if="redemption.sale_url"
                                :href="redemption.sale_url"
                                class="font-medium text-primary hover:underline"
                            >
                                {{ redemption.sale_invoice_no ?? '—' }}
                            </Link>
                            <template v-else>{{ redemption.sale_invoice_no ?? '—' }}</template>
                        </ShadTableCell>
                        <ShadTableCell class="px-4 py-3 text-foreground">{{ redemption.amount }}</ShadTableCell>
                        <ShadTableCell class="px-4 py-3 text-foreground">{{ redemption.redeemed_on ?? '—' }}</ShadTableCell>
                        <ShadTableCell class="px-4 py-3 text-foreground">{{ redemption.reversed_at ?? '—' }}</ShadTableCell>
                    </ShadTableRow>
                </ShadTableBody>
            </ShadTable>
        </div>
    </ShadCard>

    <ShadCard as="section" v-if="can.cancel && urls.cancel" class="rounded-xl border border-border bg-card p-5 shadow-sm block ring-0 gap-0 overflow-visible">
        <h2 class="text-base font-semibold text-foreground">{{ labels.cancel_action }}</h2>
        <p class="mt-1 text-xs text-muted-foreground">{{ labels.cancel_hint }}</p>
        <p v-if="cancelErrors.voucher" class="mt-2 text-xs font-medium text-destructive" role="alert">
            {{ cancelErrors.voucher }}
        </p>
        <div class="mt-3">
            <ShadButton
                type="button"
                class="rounded-lg bg-destructive px-3 py-1.5 text-sm font-medium text-destructive-foreground hover:bg-destructive/90 disabled:opacity-60"
                :disabled="cancelForm.processing"
                @click="askCancel"
            >
                {{ labels.cancel_action }}
            </ShadButton>
        </div>

        <ConfirmDialog
            :show="confirmingCancel"
            :title="labels.cancel_action"
            :message="labels.cancel_confirm"
            :confirm-label="labels.cancel_action"
            :cancel-label="labels.cancel"
            :processing="cancelForm.processing"
            destructive
            @confirm="confirmCancel"
            @cancel="confirmingCancel = false"
        />
    </ShadCard>
</template>
