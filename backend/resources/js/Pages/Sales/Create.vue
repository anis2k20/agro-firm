<script setup lang="ts">
import ShadButton from '@/components/ui/button/Button.vue';
import ShadCard from '@/components/ui/card/Card.vue';
import { computed, ref, watch } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/layouts/AdminLayout.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import FormField from '@/components/app/FormField.vue';
import TextInput from '@/components/app/TextInput.vue';
import TextArea from '@/components/app/TextArea.vue';
import Select from '@/components/app/Select.vue';
import Checkbox from '@/components/app/Checkbox.vue';

defineOptions({ layout: AdminLayout });

interface ProductUnit {
    unit: string;
    factor: string;
}

interface ProductOption {
    id: number;
    name: string;
    kind: string;
    stock_mode: string;
    base_unit: string;
    base_unit_label: string;
    default_price: string;
    units: ProductUnit[];
    lot_remaining: string | null;
}

interface SaleItemRow {
    product_id: string;
    entered_unit: string;
    entered_qty: string;
    unit_price: string;
    line_discount_type: string;
    line_discount_value: string;
    livestock_unit_id: string;
    weight_kg: string;
}

interface SalePaymentRow {
    method: string;
    amount: string;
    paid_on: string;
    reference: string;
    voucher_code: string;
}

interface SaleForm {
    customer_id: string;
    sold_on: string;
    notes: string;
    discount_type: string;
    discount_value: string;
    confirm_withdrawal: boolean;
    items: SaleItemRow[];
    payments: SalePaymentRow[];
}

const props = defineProps<{
    title: string;
    hint: string;
    today: string;
    options: {
        customers: Record<string, string>;
        units: Record<string, string>;
        payment_methods: Record<string, string>;
        discount_types: Record<string, string>;
    };
    products: ProductOption[];
    can: { override_withdrawal: boolean };
    urls: { store: string; index: string };
    labels: Record<string, string>;
}>();

const productById = computed(() => new Map(props.products.map((product) => [String(product.id), product])));

function toOptions(source: Record<string, string>): { value: string; label: string }[] {
    return Object.entries(source).map(([value, label]) => ({ value, label }));
}

const customerOptions = computed(() => toOptions(props.options.customers));
const unitOptions = computed(() => toOptions(props.options.units));
const paymentMethodOptions = computed(() => toOptions(props.options.payment_methods));
const discountTypeOptions = computed(() => toOptions(props.options.discount_types));
const productOptions = computed(() =>
    props.products.map((product) => ({
        value: String(product.id),
        label: `${product.name} — ${product.base_unit_label}`,
    })),
);

const form = useForm<SaleForm>({
    customer_id: '',
    sold_on: props.today,
    notes: '',
    discount_type: 'none',
    discount_value: '0.00',
    confirm_withdrawal: false,
    items: [
        {
            product_id: '',
            entered_unit: '',
            entered_qty: '',
            unit_price: '',
            line_discount_type: 'none',
            line_discount_value: '0.00',
            livestock_unit_id: '',
            weight_kg: '',
        },
    ],
    payments: [
        {
            method: 'cash',
            amount: '',
            paid_on: props.today,
            reference: '',
            voucher_code: '',
        },
    ],
});

const DECIMAL_SCALE = 8;
const SCALE_UNIT = 100000000n;

function parseDecimal(value: string | number | null | undefined): bigint | null {
    const trimmed = String(value ?? '').trim();

    if (!/^-?\d+(\.\d+)?$/.test(trimmed)) {
        return null;
    }

    const negative = trimmed.startsWith('-');
    const unsigned = negative ? trimmed.slice(1) : trimmed;
    const [whole, fraction = ''] = unsigned.split('.');
    const scaledFraction = (fraction + '0'.repeat(DECIMAL_SCALE)).slice(0, DECIMAL_SCALE);
    const scaled = BigInt(whole || '0') * SCALE_UNIT + BigInt(scaledFraction || '0');

    return negative ? -scaled : scaled;
}

function roundHalfUp(value: bigint, dropDecimals: number): bigint {
    if (dropDecimals <= 0) {
        return value;
    }

    const divisor = 10n ** BigInt(dropDecimals);
    const remainder = value % divisor;
    const quotient = value / divisor;

    return remainder * 2n >= divisor ? quotient + 1n : quotient;
}

function roundToScale(value: bigint, decimals: number): bigint {
    const drop = DECIMAL_SCALE - decimals;

    if (drop <= 0) {
        return value;
    }

    return roundHalfUp(value, drop) * 10n ** BigInt(drop);
}

function multiplyTruncated(left: bigint, right: bigint): bigint {
    return (left * right) / SCALE_UNIT;
}

function divideTruncated(left: bigint, right: bigint): bigint {
    if (right === 0n) {
        return 0n;
    }

    return (left * SCALE_UNIT) / right;
}

function formatMoney(value: bigint): string {
    const cents = roundHalfUp(value, DECIMAL_SCALE - 2);
    const absolute = cents < 0n ? -cents : cents;
    const whole = absolute / 100n;
    const fraction = (absolute % 100n).toString().padStart(2, '0');

    return `${cents < 0n ? '-' : ''}${whole}.${fraction}`;
}

function calculateDiscount(base: bigint, type: string, value: string): bigint {
    if (type !== 'amount' && type !== 'percent') {
        return 0n;
    }

    const parsed = parseDecimal(value);

    if (parsed === null || parsed < 0n) {
        return 0n;
    }

    const discountValue = roundToScale(parsed, 2);

    if (type === 'amount') {
        return discountValue > base ? base : discountValue;
    }

    if (discountValue > 100n * SCALE_UNIT) {
        return base;
    }

    const fraction = divideTruncated(discountValue, 100n * SCALE_UNIT);
    const discount = roundToScale(multiplyTruncated(base, fraction), 2);

    return discount > base ? base : discount;
}

function estimateLine(row: SaleItemRow): bigint | null {
    const product = productFor(row);

    if (!product || row.entered_unit === '') {
        return null;
    }

    const quantity = parseDecimal(row.entered_qty);
    const unitPrice = parseDecimal(row.unit_price);

    if (quantity === null || quantity <= 0n || unitPrice === null || unitPrice < 0n) {
        return null;
    }

    const unit = product.units.find((candidate) => candidate.unit === row.entered_unit);
    const factor = parseDecimal(unit?.factor ?? '1');

    if (factor === null || factor <= 0n) {
        return null;
    }

    const baseQuantity = roundToScale(multiplyTruncated(quantity, factor), 3);

    if (baseQuantity <= 0n) {
        return null;
    }

    const amount = roundToScale(multiplyTruncated(baseQuantity, unitPrice), 2);
    const lineDiscount = calculateDiscount(amount, row.line_discount_type, row.line_discount_value);

    return amount - lineDiscount;
}

const estimatedTotal = computed(() => {
    let postLineSubtotal = 0n;

    for (const row of form.items) {
        const lineTotal = estimateLine(row);

        if (lineTotal !== null) {
            postLineSubtotal += lineTotal;
        }
    }

    const invoiceDiscount = calculateDiscount(
        postLineSubtotal,
        form.discount_type,
        form.discount_value,
    );

    return postLineSubtotal - invoiceDiscount;
});

const estimatedTotalDisplay = computed(() => formatMoney(estimatedTotal.value));

function lineTotalFor(row: SaleItemRow): string {
    const lineTotal = estimateLine(row);

    return lineTotal === null ? '—' : formatMoney(lineTotal);
}

const paidTotal = computed(() => {
    let total = 0n;

    for (const row of form.payments) {
        const amount = parseDecimal(row.amount);

        if (amount !== null && amount > 0n) {
            total += roundToScale(amount, 2);
        }
    }

    return total;
});

const dueAmount = computed(() => estimatedTotal.value - paidTotal.value);
const dueAmountDisplay = computed(() => formatMoney(dueAmount.value));
const showDue = computed(() => dueAmount.value !== 0n);
const paymentEdited = ref<boolean[]>([false]);

function setPaymentAmount(index: number, value: string | number | null): void {
    const payment = form.payments[index];

    if (!payment) {
        return;
    }

    payment.amount = value === null ? '' : String(value);
    paymentEdited.value[index] = true;
}

function syncAutoPayment(): void {
    const first = form.payments[0];

    if (!first || paymentEdited.value[0]) {
        return;
    }

    let nextAmount = '';

    if (estimatedTotal.value > 0n) {
        let otherPayments = 0n;

        for (const row of form.payments.slice(1)) {
            const amount = parseDecimal(row.amount);

            if (amount !== null && amount > 0n) {
                otherPayments += roundToScale(amount, 2);
            }
        }

        const remaining = estimatedTotal.value - otherPayments;
        nextAmount = remaining > 0n ? formatMoney(remaining) : '';
    }

    if (first.amount !== nextAmount) {
        first.amount = nextAmount;
    }
}

watch(
    () => [estimatedTotal.value, paymentEdited.value.slice(), form.payments.map((row) => row.amount)],
    syncAutoPayment,
    { immediate: true },
);

const errors = computed<Record<string, string | undefined>>(
    () => form.errors as unknown as Record<string, string | undefined>,
);

function errorFor(key: string): string | undefined {
    return errors.value[key];
}

function productFor(row: SaleItemRow): ProductOption | undefined {
    return productById.value.get(String(row.product_id));
}

function isDirect(row: SaleItemRow): boolean {
    return productFor(row)?.stock_mode === 'direct';
}

function unitOptionsFor(row: SaleItemRow): { value: string; label: string }[] {
    const product = productFor(row);

    if (!product) {
        return [];
    }

    return product.units.map((unit) => ({
        value: unit.unit,
        label: unit.factor === '1' ? unit.unit : `${unit.unit} (×${unit.factor})`,
    }));
}

function selectProduct(row: SaleItemRow, value: string | number | null): void {
    row.product_id = value === null ? '' : String(value);
    const product = productFor(row);

    if (!product) {
        row.entered_unit = '';
        return;
    }

    row.entered_unit = product.units[0]?.unit ?? product.base_unit;
    row.unit_price = product.default_price;

    if (product.stock_mode !== 'direct') {
        row.livestock_unit_id = '';
        row.weight_kg = '';
    }
}

function selectEnteredUnit(row: SaleItemRow, value: string | number | null): void {
    row.entered_unit = value === null ? '' : String(value);
}

function addItem(): void {
    form.items.push({
        product_id: '',
        entered_unit: '',
        entered_qty: '',
        unit_price: '',
        line_discount_type: 'none',
        line_discount_value: '0.00',
        livestock_unit_id: '',
        weight_kg: '',
    });
}

function removeItem(index: number): void {
    if (form.items.length <= 1) {
        return;
    }

    form.items.splice(index, 1);
}

function addPayment(): void {
    form.payments.push({
        method: 'cash',
        amount: '',
        paid_on: props.today,
        reference: '',
        voucher_code: '',
    });
    paymentEdited.value.push(false);
}

function removePayment(index: number): void {
    if (form.payments.length <= 1) {
        return;
    }

    form.payments.splice(index, 1);
    paymentEdited.value.splice(index, 1);
}

function submit(): void {
    form.post(props.urls.store, { preserveScroll: true });
}
</script>

<template>

    <Head :title="title" />
    <PageHeader :title="title">
        <template #actions>
            <Link :href="urls.index"
                class="rounded-lg border border-border bg-card px-3 py-1.5 text-sm font-medium text-foreground hover:bg-accent">
                {{ labels.back }}
            </Link>
        </template>
    </PageHeader>

    <p class="-mt-3 mb-4 text-sm text-muted-foreground">{{ hint }}</p>

    <form class="space-y-5" novalidate @submit.prevent="submit">
        <div class="grid gap-5 xl:grid-cols-[minmax(0,1fr)_22rem] xl:items-start">
            <div class="space-y-5">
                <ShadCard as="section"
                    class="rounded-xl border border-border bg-card p-5 shadow-sm block ring-0 gap-0 overflow-visible">
                    <h2 class="mb-4 text-base font-semibold text-foreground">{{ labels.header }}</h2>
                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        <FormField :label="labels.customer" for-id="sale-customer" :error="form.errors.customer_id">
                            <Select id="sale-customer" v-model="form.customer_id" name="customer_id"
                                :options="customerOptions" :placeholder="labels.walk_in"
                                :invalid="Boolean(form.errors.customer_id)" />
                        </FormField>

                        <FormField :label="labels.sold_on" for-id="sale-date" :error="form.errors.sold_on" required>
                            <TextInput id="sale-date" v-model="form.sold_on" type="date" name="sold_on" :max="today"
                                required :invalid="Boolean(form.errors.sold_on)" />
                        </FormField>

                        <div class="sm:col-span-2 lg:col-span-3">
                            <FormField :label="labels.notes" for-id="sale-notes" :error="form.errors.notes">
                                <TextArea id="sale-notes" v-model="form.notes" name="notes" :rows="2" maxlength="2000"
                                    :invalid="Boolean(form.errors.notes)" />
                            </FormField>
                        </div>
                    </div>
                </ShadCard>

                <ShadCard as="section"
                    class="rounded-xl border border-border bg-card p-5 shadow-sm block ring-0 gap-0 overflow-visible">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 class="text-base font-semibold text-foreground">{{ labels.items }}</h2>
                            <p class="mt-1 text-xs text-muted-foreground">{{ labels.items_hint }}</p>
                        </div>
                        <ShadButton type="button"
                            class="rounded-lg border border-border bg-card px-3 py-2 text-sm font-medium text-foreground hover:bg-accent"
                            @click="addItem">
                            {{ labels.add_item }}
                        </ShadButton>
                    </div>
                    <p v-if="errorFor('items')" class="mt-2 text-xs font-medium text-destructive" role="alert">
                        {{ errorFor('items') }}
                    </p>

                    <div class="mt-4 space-y-3">
                        <div v-for="(row, index) in form.items" :key="index"
                            class="space-y-3 rounded-lg border border-border bg-background p-4">
                            <div class="grid gap-3 sm:grid-cols-2 2xl:grid-cols-3">
                                <FormField :label="`${labels.product} #${index + 1}`"
                                    :for-id="`sale-item-product-${index}`"
                                    :error="errorFor(`items.${index}.product_id`)" required>
                                    <Select :id="`sale-item-product-${index}`" :model-value="row.product_id"
                                        :options="productOptions" :placeholder="labels.none"
                                        :invalid="Boolean(errorFor(`items.${index}.product_id`))"
                                        @update:model-value="(value) => selectProduct(row, value)" />
                                </FormField>

                                <FormField :label="labels.entered_unit" :for-id="`sale-item-unit-${index}`"
                                    :error="errorFor(`items.${index}.entered_unit`)" required>
                                    <Select :id="`sale-item-unit-${index}`" :model-value="row.entered_unit"
                                        :options="unitOptionsFor(row)" :placeholder="labels.select_unit"
                                        :invalid="Boolean(errorFor(`items.${index}.entered_unit`))"
                                        @update:model-value="(value) => selectEnteredUnit(row, value)" />
                                </FormField>

                                <FormField :label="labels.entered_qty" :for-id="`sale-item-qty-${index}`"
                                    :error="errorFor(`items.${index}.entered_qty`)" required>
                                    <TextInput :id="`sale-item-qty-${index}`" v-model="row.entered_qty" type="number"
                                        min="0.001" step="0.001" inputmode="decimal" required
                                        :invalid="Boolean(errorFor(`items.${index}.entered_qty`))" />
                                </FormField>

                                <FormField :label="labels.unit_price" :for-id="`sale-item-price-${index}`"
                                    :error="errorFor(`items.${index}.unit_price`)" required>
                                    <TextInput :id="`sale-item-price-${index}`" v-model="row.unit_price" type="number"
                                        min="0" step="0.01" inputmode="decimal" required
                                        :invalid="Boolean(errorFor(`items.${index}.unit_price`))" />
                                </FormField>

                                <FormField :label="labels.line_discount" :for-id="`sale-item-discount-type-${index}`"
                                    :error="errorFor(`items.${index}.line_discount_type`)">
                                    <Select :id="`sale-item-discount-type-${index}`" v-model="row.line_discount_type"
                                        :options="discountTypeOptions"
                                        :invalid="Boolean(errorFor(`items.${index}.line_discount_type`))" />
                                </FormField>

                                <FormField :label="labels.line_discount_value"
                                    :for-id="`sale-item-discount-value-${index}`"
                                    :error="errorFor(`items.${index}.line_discount_value`)">
                                    <TextInput :id="`sale-item-discount-value-${index}`"
                                        v-model="row.line_discount_value" type="number" min="0" step="0.01"
                                        inputmode="decimal"
                                        :invalid="Boolean(errorFor(`items.${index}.line_discount_value`))" />
                                </FormField>

                                <template v-if="isDirect(row)">
                                    <FormField :label="labels.livestock_unit" :for-id="`sale-item-unit-${index}`"
                                        :error="errorFor(`items.${index}.livestock_unit_id`)" required>
                                        <Select :id="`sale-item-unit-${index}`" v-model="row.livestock_unit_id"
                                            :options="unitOptions" :placeholder="labels.none"
                                            :invalid="Boolean(errorFor(`items.${index}.livestock_unit_id`))" />
                                    </FormField>

                                    <FormField :label="labels.weight_kg" :for-id="`sale-item-weight-${index}`"
                                        :error="errorFor(`items.${index}.weight_kg`)">
                                        <TextInput :id="`sale-item-weight-${index}`" v-model="row.weight_kg"
                                            type="number" min="0.001" step="0.001" inputmode="decimal"
                                            :invalid="Boolean(errorFor(`items.${index}.weight_kg`))" />
                                    </FormField>
                                </template>
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div class="rounded-lg border border-border bg-card px-3 py-1.5 text-sm">
                                    <span class="text-muted-foreground">{{ labels.line_total }}:</span>
                                    <span class="ms-1 font-semibold text-foreground">{{ lineTotalFor(row) }}</span>
                                </div>
                                <ShadButton type="button"
                                    class="rounded-lg border border-border bg-card px-3 py-1.5 text-sm font-medium text-foreground hover:bg-accent disabled:opacity-60"
                                    :disabled="form.items.length <= 1" @click="removeItem(index)">
                                    {{ labels.delete }}
                                </ShadButton>
                            </div>
                        </div>
                    </div>

                </ShadCard>

                <!-- additional -->
                 <div class="grid gap-5 sm:grid-cols-2 ">
                <ShadCard as="section"
                    class="rounded-xl border border-border bg-card p-5 shadow-sm block ring-0 gap-0 overflow-visible">
                    <h2 class="mb-3 text-base font-semibold text-foreground">{{ labels.withdrawal }}</h2>
                    <Checkbox v-model="form.confirm_withdrawal" :label="labels.confirm_withdrawal" />
                    <p class="mt-2 text-xs text-muted-foreground">{{ labels.confirm_withdrawal_hint }}</p>
                    <p v-if="errorFor('withdrawal')" class="mt-2 text-xs font-medium text-destructive" role="alert">
                        {{ errorFor('withdrawal') }}
                    </p>
                </ShadCard>

                <ShadCard as="section"
                    class="rounded-xl border border-border bg-card p-5 shadow-sm block ring-0 gap-0 overflow-visible">
                    <h2 class="mb-4 text-base font-semibold text-foreground">{{ labels.discount }}</h2>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <FormField :label="labels.discount_type" for-id="sale-discount-type"
                            :error="form.errors.discount_type">
                            <Select id="sale-discount-type" v-model="form.discount_type" name="discount_type"
                                :options="discountTypeOptions" :invalid="Boolean(form.errors.discount_type)" />
                        </FormField>

                        <FormField :label="labels.discount_value" for-id="sale-discount-value"
                            :error="form.errors.discount_value">
                            <TextInput id="sale-discount-value" v-model="form.discount_value" type="number"
                                name="discount_value" min="0" step="0.01" inputmode="decimal"
                                :invalid="Boolean(form.errors.discount_value)" />
                        </FormField>
                    </div>
                </ShadCard>
                </div>

            </div>

            <aside class="space-y-5 xl:sticky xl:top-24">


                <ShadCard as="section"
                    class="rounded-xl border border-border bg-card p-5 shadow-sm block ring-0 gap-0 overflow-visible">
                    <h2 class="text-base font-semibold text-foreground">{{ labels.payments }}</h2>
                    <p class="mt-1 text-xs text-muted-foreground">{{ labels.payments_hint }}</p>
                    <p v-if="errorFor('payments')" class="mt-2 text-xs font-medium text-destructive" role="alert">
                        {{ errorFor('payments') }}
                    </p>

                    <div class="mt-3 space-y-2">
                        <div class="flex items-center justify-between rounded-lg border border-border bg-background px-3 py-2 text-sm">
                            <span class="text-muted-foreground">{{ labels.total }}</span>
                            <span class="font-semibold text-foreground">{{ estimatedTotalDisplay }}</span>
                        </div>
                        <div v-if="showDue"
                            class="flex items-center justify-between rounded-lg border border-destructive/40 bg-destructive/10 px-3 py-2 text-sm text-destructive"
                            role="status">
                            <span>{{ labels.due_amount }}</span>
                            <span class="font-semibold">{{ dueAmountDisplay }}</span>
                        </div>
                    </div>

                    <div class="mt-4 space-y-3">
                        <div v-for="(row, index) in form.payments" :key="index"
                            class="space-y-3 rounded-lg border border-border bg-background p-4">
                            <div class="flex flex-col gap-3">
                                <FormField :label="`${labels.payment_method} #${index + 1}`"
                                    :for-id="`sale-payment-method-${index}`"
                                    :error="errorFor(`payments.${index}.method`)" required>
                                    <Select :id="`sale-payment-method-${index}`" v-model="row.method"
                                        :options="paymentMethodOptions"
                                        :invalid="Boolean(errorFor(`payments.${index}.method`))" />
                                </FormField>

                                <FormField :label="labels.payment_amount" :for-id="`sale-payment-amount-${index}`"
                                    :error="errorFor(`payments.${index}.amount`)" required>
                                    <TextInput :id="`sale-payment-amount-${index}`" :model-value="row.amount"
                                        type="number" min="0.01" step="0.01" inputmode="decimal" required
                                        :invalid="Boolean(errorFor(`payments.${index}.amount`))"
                                        @update:model-value="(value) => setPaymentAmount(index, value)" />
                                </FormField>

                                <FormField :label="labels.paid_on" :for-id="`sale-payment-date-${index}`"
                                    :error="errorFor(`payments.${index}.paid_on`)">
                                    <TextInput :id="`sale-payment-date-${index}`" v-model="row.paid_on" type="date"
                                        :max="today" :invalid="Boolean(errorFor(`payments.${index}.paid_on`))" />
                                </FormField>

                                <FormField :label="labels.reference" :for-id="`sale-payment-reference-${index}`"
                                    :error="errorFor(`payments.${index}.reference`)">
                                    <TextInput :id="`sale-payment-reference-${index}`" v-model="row.reference"
                                        maxlength="60" :invalid="Boolean(errorFor(`payments.${index}.reference`))" />
                                </FormField>

                                <FormField v-if="row.method === 'voucher'" :label="labels.voucher_code"
                                    :for-id="`sale-payment-voucher-${index}`"
                                    :error="errorFor(`payments.${index}.voucher_code`)" :hint="labels.voucher_code_hint"
                                    required>
                                    <TextInput :id="`sale-payment-voucher-${index}`" v-model="row.voucher_code"
                                        maxlength="12" autocomplete="off"
                                        :invalid="Boolean(errorFor(`payments.${index}.voucher_code`))" />
                                </FormField>
                            </div>

                            <div>
                                <ShadButton type="button"
                                    class="rounded-lg border border-border bg-card px-3 py-1.5 text-sm font-medium text-foreground hover:bg-accent disabled:opacity-60"
                                    :disabled="form.payments.length <= 1" @click="removePayment(index)">
                                    {{ labels.delete }}
                                </ShadButton>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4">
                        <ShadButton type="button"
                            class="rounded-lg border border-border bg-card px-3 py-2 text-sm font-medium text-foreground hover:bg-accent"
                            @click="addPayment">
                            {{ labels.add_payment }}
                        </ShadButton>
                    </div>
                </ShadCard>

                <div class="grid gap-2">
                    <ShadButton type="submit"
                        class="inline-flex min-h-11 w-full items-center justify-center rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-primary-foreground shadow-sm transition-colors hover:bg-primary/90 disabled:cursor-not-allowed disabled:opacity-60"
                        :disabled="form.processing" :aria-busy="form.processing ? 'true' : 'false'">
                        {{ labels.record }}
                    </ShadButton>
                    <Link :href="urls.index"
                        class="inline-flex min-h-10 items-center justify-center rounded-lg border border-border bg-card px-3 py-2 text-sm font-medium text-foreground hover:bg-accent">
                        {{ labels.cancel }}
                    </Link>
                </div>
            </aside>
        </div>
    </form>
</template>
