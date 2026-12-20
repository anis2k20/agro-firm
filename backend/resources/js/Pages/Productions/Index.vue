<script setup lang="ts">
import ShadButton from '@/components/ui/button/Button.vue';
import ShadCard from '@/components/ui/card/Card.vue';
import { computed, ref, watch } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/layouts/AdminLayout.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import DataTable from '@/components/app/DataTable.vue';
import Pagination from '@/components/app/Pagination.vue';
import FormField from '@/components/app/FormField.vue';
import TextInput from '@/components/app/TextInput.vue';
import TextArea from '@/components/app/TextArea.vue';
import Select from '@/components/app/Select.vue';
import RowVoidForm from '@/components/app/RowVoidForm.vue';
import type { Paginator, TableColumn } from '@/types';

defineOptions({ layout: AdminLayout });

interface ProductionRow {
    id: number;
    produced_on: string | null;
    livestock_unit_code: string | null;
    unit_show_url: string | null;
    product_name: string | null;
    base_unit_label: string | null;
    quantity: string;
    lot_remaining: string | null;
    notes: string | null;
    is_voided: boolean;
    void_reason: string | null;
    voided_at: string | null;
    void_url?: string;
}

const props = defineProps<{
    title: string;
    hint: string;
    filters: {
        date: string;
        livestock_unit_id: number | null;
    };
    options: {
        units: Record<string, string>;
        products: Record<string, string>;
    };
    records: Paginator<ProductionRow>;
    today: string;
    can: { manage: boolean; void: boolean };
    urls: { index: string; store: string };
    labels: {
        quick_entry: string;
        record: string;
        list_title: string;
        all_dates: string;
        empty: string;
        no_lot_products: string;
        filter: string;
        reset: string;
        none: string;
        active: string;
        actions: string;
        cancel: string;
        previous: string;
        next: string;
        date: string;
        unit: string;
        product: string;
        quantity: string;
        lot_remaining: string;
        notes: string;
        status: string;
        voided: string;
        void_reason: string;
        void_action: string;
    };
}>();

function toOptions(source: Record<string, string>): { value: string; label: string }[] {
    return Object.entries(source).map(([value, label]) => ({ value, label }));
}

const unitOptions = computed(() => toOptions(props.options.units));
const productOptions = computed(() => toOptions(props.options.products));
const hasProducts = computed(() => productOptions.value.length > 0);

const allDates = computed(() => props.filters.date === 'all');
const dateFilter = ref(allDates.value ? '' : props.filters.date);
const selectedUnit = ref(
    props.filters.livestock_unit_id === null ? '' : String(props.filters.livestock_unit_id),
);
const loading = ref(false);

const columns = computed<TableColumn[]>(() => {
    const result: TableColumn[] = [
        { key: 'produced_on', label: props.labels.date },
        { key: 'livestock_unit_code', label: props.labels.unit },
        { key: 'product_name', label: props.labels.product },
        { key: 'quantity', label: props.labels.quantity },
        { key: 'lot_remaining', label: props.labels.lot_remaining },
        { key: 'notes', label: props.labels.notes },
        { key: 'status', label: props.labels.status },
    ];

    if (props.can.void) {
        result.push({ key: 'actions', label: props.labels.actions });
    }

    return result;
});

const form = useForm({
    produced_on: props.today,
    livestock_unit_id: selectedUnit.value,
    product_id: '',
    quantity: '',
    notes: '',
});

watch(
    () => props.filters.date,
    (value) => {
        const next = value === 'all' ? '' : value;

        if (dateFilter.value !== next) {
            dateFilter.value = next;
        }
    },
);

watch(
    () => props.filters.livestock_unit_id,
    (value) => {
        const next = value === null ? '' : String(value);

        if (selectedUnit.value !== next) {
            selectedUnit.value = next;
        }
    },
);

function applyFilter(): void {
    const query: Record<string, string> = {};

    if (dateFilter.value !== '') {
        query.date = dateFilter.value;
    }

    if (selectedUnit.value !== '') {
        query.livestock_unit_id = selectedUnit.value;
    }

    loading.value = true;

    router.get(props.urls.index, query, {
        preserveState: true,
        replace: true,
        onFinish: () => {
            loading.value = false;
        },
    });
}

function resetFilter(): void {
    dateFilter.value = '';
    selectedUnit.value = '';
    loading.value = true;

    router.get(props.urls.index, {}, {
        preserveState: true,
        replace: true,
        onFinish: () => {
            loading.value = false;
        },
    });
}

function showAllDates(): void {
    loading.value = true;

    router.get(props.urls.index, { date: 'all' }, {
        preserveState: true,
        replace: true,
        onFinish: () => {
            loading.value = false;
        },
    });
}

function submit(): void {
    form.post(props.urls.store, {
        preserveScroll: true,
        onSuccess: () => {
            form.reset('product_id', 'quantity', 'notes');
        },
    });
}
</script>

<template>
    <Head :title="title" />
    <PageHeader :title="title" />
    <p class="-mt-3 mb-4 text-sm text-muted-foreground">{{ hint }}</p>

    <form class="mb-4 flex flex-wrap items-end gap-2" role="search" @submit.prevent="applyFilter">
        <label class="block space-y-1.5">
            <span class="text-sm font-medium text-foreground">{{ labels.date }}</span>
            <TextInput
                id="production-filter-date"
                v-model="dateFilter"
                type="date"
                name="date"
                :max="today"
                class="w-44"
            />
        </label>
        <label class="block space-y-1.5">
            <span class="text-sm font-medium text-foreground">{{ labels.unit }}</span>
            <Select v-model="selectedUnit" :options="unitOptions" :placeholder="labels.none" />
        </label>
        <ShadButton
            type="submit"
            class="rounded-lg border border-border bg-card px-3 py-2 text-sm font-medium text-foreground hover:bg-accent"
        >
            {{ labels.filter }}
        </ShadButton>
        <ShadButton
            v-if="allDates || filters.livestock_unit_id !== null"
            type="button"
            class="rounded-lg border border-border bg-card px-3 py-2 text-sm font-medium text-foreground hover:bg-accent"
            @click="resetFilter"
        >
            {{ labels.reset }}
        </ShadButton>
        <ShadButton
            v-if="!allDates"
            type="button"
            class="rounded-lg border border-border bg-card px-3 py-2 text-sm font-medium text-foreground hover:bg-accent"
            @click="showAllDates"
        >
            {{ labels.all_dates }}
        </ShadButton>
    </form>

    <ShadCard as="section" v-if="can.manage" class="mb-4 rounded-xl border border-border bg-card p-5 shadow-sm block ring-0 gap-0 overflow-visible">
        <h2 class="mb-4 text-lg font-semibold text-foreground">{{ labels.quick_entry }}</h2>

        <p v-if="!hasProducts" class="text-sm text-muted-foreground">{{ labels.no_lot_products }}</p>

        <form v-else class="space-y-4" novalidate @submit.prevent="submit">
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <FormField :label="labels.date" for-id="production-date" :error="form.errors.produced_on" required>
                    <TextInput
                        id="production-date"
                        v-model="form.produced_on"
                        type="date"
                        name="produced_on"
                        :max="today"
                        required
                        :invalid="Boolean(form.errors.produced_on)"
                    />
                </FormField>

                <FormField :label="labels.unit" for-id="production-unit" :error="form.errors.livestock_unit_id" required>
                    <Select
                        id="production-unit"
                        v-model="form.livestock_unit_id"
                        :options="unitOptions"
                        :placeholder="labels.none"
                        :invalid="Boolean(form.errors.livestock_unit_id)"
                    />
                </FormField>

                <FormField
                    :label="labels.product"
                    for-id="production-product"
                    :error="form.errors.product_id"
                    required
                >
                    <Select
                        id="production-product"
                        v-model="form.product_id"
                        :options="productOptions"
                        :placeholder="labels.none"
                        :invalid="Boolean(form.errors.product_id)"
                    />
                </FormField>

                <FormField
                    :label="labels.quantity"
                    for-id="production-quantity"
                    :error="form.errors.quantity"
                    required
                >
                    <TextInput
                        id="production-quantity"
                        v-model="form.quantity"
                        type="number"
                        name="quantity"
                        min="0"
                        step="0.001"
                        inputmode="decimal"
                        required
                        :invalid="Boolean(form.errors.quantity)"
                    />
                </FormField>

                <div class="sm:col-span-2 lg:col-span-4">
                    <FormField :label="labels.notes" for-id="production-notes" :error="form.errors.notes">
                        <TextArea
                            id="production-notes"
                            v-model="form.notes"
                            name="notes"
                            :rows="2"
                            maxlength="2000"
                            :invalid="Boolean(form.errors.notes)"
                        />
                    </FormField>
                </div>
            </div>

            <ShadButton
                type="submit"
                class="inline-flex items-center justify-center rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-primary-foreground shadow-sm transition-colors hover:bg-primary/90 disabled:cursor-not-allowed disabled:opacity-60"
                :disabled="form.processing"
            >
                {{ labels.record }}
            </ShadButton>
        </form>
    </ShadCard>

    <section>
        <h2 class="mb-3 text-lg font-semibold text-foreground">{{ labels.list_title }}</h2>

        <DataTable :columns="columns" :rows="records.data" :loading="loading" :empty="labels.empty">
            <template #cell-livestock_unit_code="{ row }">
                <Link
                    v-if="row.unit_show_url && row.livestock_unit_code"
                    :href="row.unit_show_url"
                    class="font-medium text-primary hover:underline"
                >
                    {{ row.livestock_unit_code }}
                </Link>
                <span v-else>—</span>
            </template>
            <template #cell-product_name="{ row }">
                <template v-if="row.product_name">
                    <div>{{ row.product_name }}</div>
                    <div v-if="row.base_unit_label" class="text-xs text-muted-foreground">
                        {{ row.base_unit_label }}
                    </div>
                </template>
                <span v-else>—</span>
            </template>
            <template #cell-lot_remaining="{ row }">
                {{ row.lot_remaining ?? '—' }}
            </template>
            <template #cell-notes="{ row }">
                {{ row.notes || '—' }}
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
                    error-field="production"
                />
            </template>
        </DataTable>
    </section>

    <div class="mt-4">
        <Pagination :paginator="records" :previous-label="labels.previous" :next-label="labels.next" />
    </div>
</template>
