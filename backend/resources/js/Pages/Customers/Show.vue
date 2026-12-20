<script setup lang="ts">
import ShadButton from '@/components/ui/button/Button.vue';
import ShadCard from '@/components/ui/card/Card.vue';
import { computed } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/layouts/AdminLayout.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import DataTable from '@/components/app/DataTable.vue';
import FormField from '@/components/app/FormField.vue';
import TextInput from '@/components/app/TextInput.vue';
import Select from '@/components/app/Select.vue';
import type { AppPageProps, TableColumn } from '@/types';

defineOptions({ layout: AdminLayout });

interface CustomerDetail {
    id: number;
    name: string;
    phone: string | null;
    address: string | null;
    notes: string | null;
    is_active: boolean;
    credit_limit?: string;
}

interface SaleRow {
    id: number;
    invoice_no: string;
    sold_on: string | null;
    total: string;
    outstanding: string | null;
    status: string | null;
    status_label: string | null;
    is_cancelled: boolean;
    show_url?: string;
}

interface LedgerRow {
    id: number;
    entry_date: string | null;
    entry_type: string | null;
    entry_type_label: string | null;
    debit: string;
    credit: string;
    balance_after: string;
    note: string | null;
    created_by_name: string | null;
}

interface VoucherRow {
    id: number;
    code: string;
    amount: string;
    balance: string;
    issued_on: string | null;
    expires_on: string | null;
    status: string | null;
    status_label: string | null;
    is_active: boolean;
    source: string | null;
    source_label: string | null;
    show_url?: string;
}

interface PortalAccount {
    phone: string;
    is_active: boolean;
    last_login_at: string | null;
}

const props = defineProps<{
    title: string;
    customer: CustomerDetail;
    summary: { current_due: string; voucher_balance: string };
    sales: SaleRow[];
    ledger_entries: LedgerRow[];
    vouchers: VoucherRow[];
    portal?: { account: PortalAccount | null };
    options?: { payment_methods: Record<string, string>

 };
    today: string;
    can: {
        manage: boolean;
        manage_portal_account: boolean;
        collect_due: boolean;
        issue_voucher: boolean;
        adjust_ledger: boolean;
        view_vouchers: boolean;
    };
    urls: {
        index: string;
        edit?: string;
        issue_voucher?: string;
        portal_store?: string;
        portal_reset?: string;
        collect_due?: string;
        adjust_ledger?: string;
    };
    labels: Record<string, string>;
}>();

const page = usePage<AppPageProps>();

const paymentMethodOptions = computed(() =>
    Object.entries(props.options?.payment_methods ?? {}).map(([value, label]) => ({ value, label })),
);

const portalCreateForm = useForm({
    phone: props.customer.phone ?? '',
    password: '',
    password_confirmation: '',
});

const portalResetForm = useForm({
    password: '',
    password_confirmation: '',
});

const dueForm = useForm({
    amount: '',
    method: 'cash',
    paid_on: props.today,
    reference: '',
});

const adjustForm = useForm({
    direction: 'debit',
    amount: '',
    entry_date: props.today,
    note: '',
});

const directionOptions = computed(() => [
    { value: 'debit', label: props.labels.direction_debit ?? 'Debit' },
    { value: 'credit', label: props.labels.direction_credit ?? 'Credit' },
]);

const salesColumns = computed<TableColumn[]>(() => [
    { key: 'invoice_no', label: props.labels.invoice_no },
    { key: 'sold_on', label: props.labels.sold_on },
    { key: 'total', label: props.labels.total },
    { key: 'outstanding', label: props.labels.outstanding },
    { key: 'status_label', label: props.labels.status },
]);

const ledgerColumns = computed<TableColumn[]>(() => [
    { key: 'entry_date', label: props.labels.entry_date },
    { key: 'entry_type_label', label: props.labels.entry_type },
    { key: 'debit', label: props.labels.debit },
    { key: 'credit', label: props.labels.credit },
    { key: 'balance_after', label: props.labels.balance_after },
    { key: 'note', label: props.labels.note },
    { key: 'created_by_name', label: props.labels.created_by },
]);

const voucherColumns = computed<TableColumn[]>(() => [
    { key: 'code', label: props.labels.voucher_code },
    { key: 'amount', label: props.labels.voucher_amount },
    { key: 'balance', label: props.labels.voucher_balance_col },
    { key: 'issued_on', label: props.labels.issued_on },
    { key: 'expires_on', label: props.labels.expires_on },
    { key: 'status_label', label: props.labels.status },
    { key: 'source_label', label: props.labels.source },
]);

function submitPortalCreate(): void {
    if (!props.urls.portal_store) {
        return;
    }

    portalCreateForm.post(props.urls.portal_store, {
        preserveScroll: true,
        onSuccess: () => portalCreateForm.reset('password', 'password_confirmation'),
    });
}

function submitPortalReset(): void {
    if (!props.urls.portal_reset) {
        return;
    }

    portalResetForm.post(props.urls.portal_reset, {
        preserveScroll: true,
        onSuccess: () => portalResetForm.reset('password', 'password_confirmation'),
    });
}

function submitDue(): void {
    if (!props.urls.collect_due) {
        return;
    }

    dueForm.post(props.urls.collect_due, {
        preserveScroll: true,
        onSuccess: () =>
            dueForm.reset('amount', 'reference').defaults({
                paid_on: props.today,
                method: 'cash',
            }),
    });
}

function submitAdjust(): void {
    if (!props.urls.adjust_ledger) {
        return;
    }

    adjustForm.post(props.urls.adjust_ledger, {
        preserveScroll: true,
        onSuccess: () =>
            adjustForm.reset('amount', 'note').defaults({
                direction: 'debit',
                entry_date: props.today,
            }),
    });
}
</script>

<template>
    <Head :title="title" />
    <PageHeader :title="title">
        <template #actions>
            <Link
                v-if="can.manage && urls.edit"
                :href="urls.edit"
                class="rounded-lg border border-border bg-card px-3 py-2 text-sm font-medium text-foreground hover:bg-accent"
            >
                {{ labels.edit }}
            </Link>
            <Link
                v-if="can.issue_voucher && urls.issue_voucher"
                :href="urls.issue_voucher"
                class="rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-primary-foreground shadow-sm hover:bg-primary/90"
            >
                {{ labels.new_voucher ?? '' }}
            </Link>
            <Link
                :href="urls.index"
                class="rounded-lg border border-border bg-card px-3 py-2 text-sm font-medium text-foreground hover:bg-accent"
            >
                {{ labels.back }}
            </Link>
        </template>
    </PageHeader>

    <p class="-mt-3 mb-4 flex items-center gap-2 text-sm text-muted-foreground">
        <span>{{ customer.phone || '—' }}</span>
        <span
            class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium"
            :class="
                customer.is_active
                    ? 'bg-success-soft text-success-soft-foreground'
                    : 'bg-muted text-muted-foreground'
            "
        >
            {{ customer.is_active ? labels.active : labels.inactive }}
        </span>
    </p>

    <div class="space-y-6">
        <ShadCard as="section" class="rounded-xl border border-border bg-card p-6 shadow-sm block ring-0 gap-0 overflow-visible">
            <h2 class="mb-4 text-base font-semibold text-foreground">{{ labels.details_title }}</h2>
            <dl class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-muted-foreground">{{ labels.name }}</dt>
                    <dd class="mt-1 text-sm text-foreground">{{ customer.name }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-muted-foreground">{{ labels.phone }}</dt>
                    <dd class="mt-1 text-sm text-foreground">{{ customer.phone || '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-muted-foreground">
                        {{ labels.current_due }}
                    </dt>
                    <dd class="mt-1 text-sm font-semibold text-foreground">{{ summary.current_due }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-muted-foreground">
                        {{ labels.voucher_balance }}
                    </dt>
                    <dd class="mt-1 text-sm text-foreground">{{ summary.voucher_balance }}</dd>
                </div>
                <div v-if="customer.credit_limit !== undefined">
                    <dt class="text-xs font-medium uppercase tracking-wide text-muted-foreground">
                        {{ labels.credit_limit }}
                    </dt>
                    <dd class="mt-1 text-sm text-foreground">{{ customer.credit_limit }}</dd>
                </div>
                <div class="sm:col-span-2 lg:col-span-4">
                    <dt class="text-xs font-medium uppercase tracking-wide text-muted-foreground">{{ labels.address }}</dt>
                    <dd class="mt-1 text-sm text-foreground">{{ customer.address || '—' }}</dd>
                </div>
                <div class="sm:col-span-2 lg:col-span-4">
                    <dt class="text-xs font-medium uppercase tracking-wide text-muted-foreground">{{ labels.notes }}</dt>
                    <dd class="mt-1 whitespace-pre-line text-sm text-foreground">{{ customer.notes || '—' }}</dd>
                </div>
            </dl>
        </ShadCard>

        <ShadCard as="section"
            v-if="can.manage_portal_account && portal"
            class="rounded-xl border border-border bg-card p-6 shadow-sm block ring-0 gap-0 overflow-visible"
        >
            <h2 class="mb-4 text-base font-semibold text-foreground">{{ labels.portal_title }}</h2>

            <template v-if="portal.account">
                <dl class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-muted-foreground">
                            {{ labels.portal_phone }}
                        </dt>
                        <dd class="mt-1 text-sm text-foreground">{{ portal.account.phone }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-muted-foreground">
                            {{ labels.portal_is_active }}
                        </dt>
                        <dd class="mt-1">
                            <span
                                class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium"
                                :class="
                                    portal.account.is_active
                                        ? 'bg-success-soft text-success-soft-foreground'
                                        : 'bg-muted text-muted-foreground'
                                "
                            >
                                {{ portal.account.is_active ? labels.active : labels.inactive }}
                            </span>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-muted-foreground">
                            {{ labels.portal_last_login_at }}
                        </dt>
                        <dd class="mt-1 text-sm text-foreground">{{ portal.account.last_login_at || '—' }}</dd>
                    </div>
                </dl>

                <form class="mt-6 space-y-4" novalidate @submit.prevent="submitPortalReset">
                    <div>
                        <h3 class="text-sm font-semibold text-foreground">{{ labels.portal_reset }}</h3>
                        <p class="mt-1 text-xs text-muted-foreground">{{ labels.portal_reset_hint }}</p>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <FormField
                            :label="labels.portal_password"
                            for-id="portal-reset-password"
                            :error="portalResetForm.errors.password"
                            required
                        >
                            <TextInput
                                id="portal-reset-password"
                                v-model="portalResetForm.password"
                                type="password"
                                name="password"
                                autocomplete="new-password"
                                minlength="8"
                                required
                                :invalid="Boolean(portalResetForm.errors.password)"
                            />
                        </FormField>
                        <FormField
                            :label="labels.portal_password_confirmation"
                            for-id="portal-reset-password-confirmation"
                            :error="portalResetForm.errors.password_confirmation"
                            required
                        >
                            <TextInput
                                id="portal-reset-password-confirmation"
                                v-model="portalResetForm.password_confirmation"
                                type="password"
                                name="password_confirmation"
                                autocomplete="new-password"
                                minlength="8"
                                required
                                :invalid="Boolean(portalResetForm.errors.password_confirmation)"
                            />
                        </FormField>
                    </div>
                    <ShadButton
                        type="submit"
                        class="inline-flex items-center justify-center rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-primary-foreground shadow-sm hover:bg-primary/90 disabled:cursor-not-allowed disabled:opacity-60"
                        :disabled="portalResetForm.processing"
                        :aria-busy="portalResetForm.processing ? 'true' : 'false'"
                    >
                        {{ labels.portal_reset }}
                    </ShadButton>
                </form>
            </template>

            <template v-else>
                <p class="mb-4 text-sm text-muted-foreground">{{ labels.portal_no_account }}</p>
                <form class="space-y-4" novalidate @submit.prevent="submitPortalCreate">
                    <div class="grid gap-4 sm:grid-cols-3">
                        <FormField
                            :label="labels.portal_phone"
                            for-id="portal-phone"
                            :error="portalCreateForm.errors.phone"
                            required
                        >
                            <TextInput
                                id="portal-phone"
                                v-model="portalCreateForm.phone"
                                type="tel"
                                name="phone"
                                inputmode="tel"
                                maxlength="30"
                                required
                                :invalid="Boolean(portalCreateForm.errors.phone)"
                            />
                        </FormField>
                        <FormField
                            :label="labels.portal_password"
                            for-id="portal-password"
                            :error="portalCreateForm.errors.password"
                            required
                        >
                            <TextInput
                                id="portal-password"
                                v-model="portalCreateForm.password"
                                type="password"
                                name="password"
                                autocomplete="new-password"
                                minlength="8"
                                required
                                :invalid="Boolean(portalCreateForm.errors.password)"
                            />
                        </FormField>
                        <FormField
                            :label="labels.portal_password_confirmation"
                            for-id="portal-password-confirmation"
                            :error="portalCreateForm.errors.password_confirmation"
                            required
                        >
                            <TextInput
                                id="portal-password-confirmation"
                                v-model="portalCreateForm.password_confirmation"
                                type="password"
                                name="password_confirmation"
                                autocomplete="new-password"
                                minlength="8"
                                required
                                :invalid="Boolean(portalCreateForm.errors.password_confirmation)"
                            />
                        </FormField>
                    </div>
                    <p
                        v-if="page.props.errors?.account"
                        class="text-xs font-medium text-destructive"
                        role="alert"
                    >
                        {{ page.props.errors.account }}
                    </p>
                    <ShadButton
                        type="submit"
                        class="inline-flex items-center justify-center rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-primary-foreground shadow-sm hover:bg-primary/90 disabled:cursor-not-allowed disabled:opacity-60"
                        :disabled="portalCreateForm.processing"
                        :aria-busy="portalCreateForm.processing ? 'true' : 'false'"
                    >
                        {{ labels.portal_create }}
                    </ShadButton>
                </form>
            </template>
        </ShadCard>

        <ShadCard as="section" v-if="can.collect_due && urls.collect_due" class="rounded-xl border border-border bg-card p-6 shadow-sm block ring-0 gap-0 overflow-visible">
            <h2 class="mb-4 text-base font-semibold text-foreground">{{ labels.due_collection }}</h2>
            <form class="space-y-4" novalidate @submit.prevent="submitDue">
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <FormField :label="labels.amount" for-id="due-amount" :error="dueForm.errors.amount" required>
                        <TextInput
                            id="due-amount"
                            v-model="dueForm.amount"
                            type="number"
                            name="amount"
                            min="0.01"
                            :max="summary.current_due"
                            step="0.01"
                            inputmode="decimal"
                            required
                            :invalid="Boolean(dueForm.errors.amount)"
                        />
                    </FormField>
                    <FormField :label="labels.payment_method" for-id="due-method" :error="dueForm.errors.method" required>
                        <Select
                            id="due-method"
                            v-model="dueForm.method"
                            name="method"
                            :options="paymentMethodOptions"
                            :invalid="Boolean(dueForm.errors.method)"
                        />
                    </FormField>
                    <FormField :label="labels.paid_on" for-id="due-paid-on" :error="dueForm.errors.paid_on">
                        <TextInput
                            id="due-paid-on"
                            v-model="dueForm.paid_on"
                            type="date"
                            name="paid_on"
                            :max="today"
                            :invalid="Boolean(dueForm.errors.paid_on)"
                        />
                    </FormField>
                    <FormField :label="labels.reference" for-id="due-reference" :error="dueForm.errors.reference">
                        <TextInput
                            id="due-reference"
                            v-model="dueForm.reference"
                            name="reference"
                            maxlength="60"
                            :invalid="Boolean(dueForm.errors.reference)"
                        />
                    </FormField>
                </div>
                <ShadButton
                    type="submit"
                    class="inline-flex items-center justify-center rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-primary-foreground shadow-sm hover:bg-primary/90 disabled:cursor-not-allowed disabled:opacity-60"
                    :disabled="dueForm.processing"
                    :aria-busy="dueForm.processing ? 'true' : 'false'"
                >
                    {{ labels.due_collection }}
                </ShadButton>
            </form>
        </ShadCard>

        <ShadCard as="section" v-if="can.adjust_ledger && urls.adjust_ledger" class="rounded-xl border border-border bg-card p-6 shadow-sm block ring-0 gap-0 overflow-visible">
            <h2 class="mb-4 text-base font-semibold text-foreground">{{ labels.ledger_adjustment }}</h2>
            <form class="space-y-4" novalidate @submit.prevent="submitAdjust">
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <FormField
                        :label="labels.direction"
                        for-id="adjust-direction"
                        :error="adjustForm.errors.direction"
                        required
                    >
                        <Select
                            id="adjust-direction"
                            v-model="adjustForm.direction"
                            name="direction"
                            :options="directionOptions"
                            :invalid="Boolean(adjustForm.errors.direction)"
                        />
                    </FormField>
                    <FormField :label="labels.amount" for-id="adjust-amount" :error="adjustForm.errors.amount" required>
                        <TextInput
                            id="adjust-amount"
                            v-model="adjustForm.amount"
                            type="number"
                            name="amount"
                            min="0.01"
                            step="0.01"
                            inputmode="decimal"
                            required
                            :invalid="Boolean(adjustForm.errors.amount)"
                        />
                    </FormField>
                    <FormField
                        :label="labels.entry_date"
                        for-id="adjust-date"
                        :error="adjustForm.errors.entry_date"
                        required
                    >
                        <TextInput
                            id="adjust-date"
                            v-model="adjustForm.entry_date"
                            type="date"
                            name="entry_date"
                            :max="today"
                            required
                            :invalid="Boolean(adjustForm.errors.entry_date)"
                        />
                    </FormField>
                    <div class="lg:col-span-4">
                        <FormField :label="labels.note" for-id="adjust-note" :error="adjustForm.errors.note" required>
                            <TextInput
                                id="adjust-note"
                                v-model="adjustForm.note"
                                name="note"
                                maxlength="200"
                                required
                                :invalid="Boolean(adjustForm.errors.note)"
                            />
                        </FormField>
                    </div>
                </div>
                <ShadButton
                    type="submit"
                    class="inline-flex items-center justify-center rounded-lg border border-border bg-card px-4 py-2 text-sm font-medium text-foreground hover:bg-accent disabled:cursor-not-allowed disabled:opacity-60"
                    :disabled="adjustForm.processing"
                    :aria-busy="adjustForm.processing ? 'true' : 'false'"
                >
                    {{ labels.ledger_adjustment }}
                </ShadButton>
            </form>
        </ShadCard>

        <section class="space-y-3">
            <h2 class="text-base font-semibold text-foreground">{{ labels.invoices }}</h2>
            <DataTable
                :columns="salesColumns"
                :rows="sales"
                :empty="labels.empty_sales"
            >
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
                <template #cell-sold_on="{ row }">{{ row.sold_on ?? '—' }}</template>
                <template #cell-outstanding="{ row }">{{ row.outstanding ?? '—' }}</template>
                <template #cell-status_label="{ row }">
                    <span
                        class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium"
                        :class="
                            row.is_cancelled
                                ? 'bg-muted text-muted-foreground'
                                : 'bg-success-soft text-success-soft-foreground'
                        "
                    >
                        {{ row.status_label }}
                    </span>
                </template>
            </DataTable>
        </section>

        <section class="space-y-3">
            <h2 class="text-base font-semibold text-foreground">{{ labels.ledger }}</h2>
            <DataTable
                :columns="ledgerColumns"
                :rows="ledger_entries"
                :empty="labels.empty_ledger"
            >
                <template #cell-entry_date="{ row }">{{ row.entry_date ?? '—' }}</template>
                <template #cell-balance_after="{ row }">
                    <span class="font-semibold">{{ row.balance_after }}</span>
                </template>
                <template #cell-note="{ row }">{{ row.note || '—' }}</template>
                <template #cell-created_by_name="{ row }">{{ row.created_by_name || '—' }}</template>
            </DataTable>
        </section>

        <section class="space-y-3">
            <h2 class="text-base font-semibold text-foreground">{{ labels.vouchers }}</h2>
            <DataTable
                :columns="voucherColumns"
                :rows="vouchers"
                :empty="labels.empty_vouchers"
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
                <template #cell-issued_on="{ row }">{{ row.issued_on ?? '—' }}</template>
                <template #cell-expires_on="{ row }">{{ row.expires_on ?? '—' }}</template>
                <template #cell-status_label="{ row }">
                    <span
                        class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium"
                        :class="
                            row.is_active
                                ? 'bg-success-soft text-success-soft-foreground'
                                : 'bg-muted text-muted-foreground'
                        "
                    >
                        {{ row.status_label }}
                    </span>
                </template>
            </DataTable>
        </section>
    </div>
</template>
