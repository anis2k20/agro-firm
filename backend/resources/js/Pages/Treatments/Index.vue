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
import Checkbox from '@/components/app/Checkbox.vue';
import RowVoidForm from '@/components/app/RowVoidForm.vue';
import type { Paginator, TableColumn } from '@/types';

defineOptions({ layout: AdminLayout });

interface TreatmentRow {
    id: number;
    given_on: string | null;
    livestock_unit_code: string | null;
    unit_show_url: string | null;
    item_name: string | null;
    kind: string | null;
    kind_label: string | null;
    dose_text: string;
    quantity: string;
    withdrawal_until: string | null;
    withdrawal_labels: string[];
    next_due_on: string | null;
    notes: string | null;
    is_voided: boolean;
    void_reason: string | null;
    voided_at: string | null;
    void_url?: string;
    unit_cost?: string;
    total_cost?: string;
}

interface TreatmentLabels {
    quick_entry: string;
    record: string;
    list_title: string;
    empty: string;
    filter: string;
    reset: string;
    none: string;
    active: string;
    actions: string;
    previous: string;
    next: string;
    kind: string;
    date: string;
    unit: string;
    item: string;
    dose_text: string;
    quantity: string;
    withdrawal_until: string;
    withdrawal_applies_to: string;
    next_due_on: string;
    notes: string;
    status: string;
    voided: string;
    void_reason: string;
    void_action: string;
    unit_cost?: string;
    total_cost?: string;
}

const props = defineProps<{
    title: string;
    hint: string;
    filters: { livestock_unit_id: number | null };
    options: {
        units: Record<string, string>;
        items: Record<string, string>;
        kinds: Record<string, string>;
        withdrawals: Record<string, string>;
    };
    records: Paginator<TreatmentRow>;
    today: string;
    can: { manage: boolean; void: boolean; see_costs: boolean };
    urls: { index: string; store: string };
    labels: TreatmentLabels;
}>();

const selectedUnit = ref(
    props.filters.livestock_unit_id === null ? '' : String(props.filters.livestock_unit_id),
);
const loading = ref(false);

const unitOptions = computed(() =>
    Object.entries(props.options.units).map(([value, label]) => ({ value, label })),
);
const itemOptions = computed(() =>
    Object.entries(props.options.items).map(([value, label]) => ({ value, label })),
);
const kindOptions = computed(() =>
    Object.entries(props.options.kinds).map(([value, label]) => ({ value, label })),
);
const withdrawalOptions = computed(() =>
    Object.entries(props.options.withdrawals).map(([value, label]) => ({ value, label })),
);

const columns = computed<TableColumn[]>(() => {
    const result: TableColumn[] = [
        { key: 'given_on', label: props.labels.date },
        { key: 'livestock_unit_code', label: props.labels.unit },
        { key: 'item_name', label: props.labels.item },
        { key: 'kind_label', label: props.labels.kind },
        { key: 'dose_text', label: props.labels.dose_text },
        { key: 'quantity', label: props.labels.quantity },
    ];

    if (props.can.see_costs) {
        result.push(
            { key: 'unit_cost', label: props.labels.unit_cost ?? '' },
            { key: 'total_cost', label: props.labels.total_cost ?? '' },
        );
    }

    result.push(
        { key: 'withdrawal_until', label: props.labels.withdrawal_until },
        { key: 'next_due_on', label: props.labels.next_due_on },
        { key: 'notes', label: props.labels.notes },
        { key: 'status', label: props.labels.status },
    );

    if (props.can.void) {
        result.push({ key: 'actions', label: props.labels.actions });
    }

    return result;
});

const form = useForm({
    kind: Object.keys(props.options.kinds)[0] ?? '',
    given_on: props.today,
    livestock_unit_id: selectedUnit.value,
    item_id: '',
    dose_text: '',
    quantity: '',
    withdrawal_until: '',
    withdrawal_applies_to: [] as string[],
    next_due_on: '',
    notes: '',
});

const errors = computed<Record<string, string | undefined>>(
    () => form.errors as unknown as Record<string, string | undefined>,
);

const withdrawalError = computed(
    () => errors.value.withdrawal_applies_to ?? errors.value['withdrawal_applies_to.0'],
);

function toggleWithdrawal(value: string, checked: boolean): void {
    const index = form.withdrawal_applies_to.indexOf(value);

    if (checked && index === -1) {
        form.withdrawal_applies_to.push(value);
    } else if (!checked && index !== -1) {
        form.withdrawal_applies_to.splice(index, 1);
    }
}

function applyFilter(): void {
    loading.value = true;

    router.get(
        props.urls.index,
        selectedUnit.value === '' ? {} : { livestock_unit_id: selectedUnit.value },
        {
            preserveState: true,
            replace: true,
            onFinish: () => {
                loading.value = false;
            },
        },
    );
}

function resetFilter(): void {
    selectedUnit.value = '';
    applyFilter();
}

watch(
    () => props.filters.livestock_unit_id,
    (value) => {
        const next = value === null ? '' : String(value);

        if (selectedUnit.value !== next) {
            selectedUnit.value = next;
        }
    },
);

function submit(): void {
    form.post(props.urls.store, {
        preserveScroll: true,
        onSuccess: () => {
            form.reset(
                'item_id',
                'dose_text',
                'quantity',
                'withdrawal_until',
                'withdrawal_applies_to',
                'next_due_on',
                'notes',
            );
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
            v-if="filters.livestock_unit_id !== null"
            type="button"
            class="rounded-lg border border-border bg-card px-3 py-2 text-sm font-medium text-foreground hover:bg-accent"
            @click="resetFilter"
        >
            {{ labels.reset }}
        </ShadButton>
    </form>

    <ShadCard as="section" v-if="can.manage" class="mb-4 rounded-xl border border-border bg-card p-5 shadow-sm block ring-0 gap-0 overflow-visible">
        <h2 class="mb-4 text-lg font-semibold text-foreground">{{ labels.quick_entry }}</h2>

        <form class="space-y-4" novalidate @submit.prevent="submit">
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <FormField :label="labels.kind" for-id="treatment-kind" :error="form.errors.kind" required>
                    <Select
                        id="treatment-kind"
                        v-model="form.kind"
                        :options="kindOptions"
                        :invalid="Boolean(form.errors.kind)"
                    />
                </FormField>

                <FormField
                    :label="labels.date"
                    for-id="treatment-given-on"
                    :error="form.errors.given_on"
                    required
                >
                    <TextInput
                        id="treatment-given-on"
                        v-model="form.given_on"
                        type="date"
                        name="given_on"
                        :max="today"
                        required
                        :invalid="Boolean(form.errors.given_on)"
                    />
                </FormField>

                <FormField
                    :label="labels.unit"
                    for-id="treatment-unit"
                    :error="form.errors.livestock_unit_id"
                    required
                >
                    <Select
                        id="treatment-unit"
                        v-model="form.livestock_unit_id"
                        :options="unitOptions"
                        :placeholder="labels.none"
                        :invalid="Boolean(form.errors.livestock_unit_id)"
                    />
                </FormField>

                <FormField
                    :label="labels.item"
                    for-id="treatment-item"
                    :error="form.errors.item_id"
                    required
                >
                    <Select
                        id="treatment-item"
                        v-model="form.item_id"
                        :options="itemOptions"
                        :placeholder="labels.none"
                        :invalid="Boolean(form.errors.item_id)"
                    />
                </FormField>

                <FormField
                    :label="labels.dose_text"
                    for-id="treatment-dose-text"
                    :error="form.errors.dose_text"
                    required
                >
                    <TextInput
                        id="treatment-dose-text"
                        v-model="form.dose_text"
                        name="dose_text"
                        maxlength="100"
                        required
                        :invalid="Boolean(form.errors.dose_text)"
                    />
                </FormField>

                <FormField
                    :label="labels.quantity"
                    for-id="treatment-quantity"
                    :error="form.errors.quantity"
                    required
                >
                    <TextInput
                        id="treatment-quantity"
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

                <FormField
                    :label="labels.withdrawal_until"
                    for-id="treatment-withdrawal-until"
                    :error="form.errors.withdrawal_until"
                >
                    <TextInput
                        id="treatment-withdrawal-until"
                        v-model="form.withdrawal_until"
                        type="date"
                        name="withdrawal_until"
                        :invalid="Boolean(form.errors.withdrawal_until)"
                    />
                </FormField>

                <FormField
                    :label="labels.next_due_on"
                    for-id="treatment-next-due-on"
                    :error="form.errors.next_due_on"
                >
                    <TextInput
                        id="treatment-next-due-on"
                        v-model="form.next_due_on"
                        type="date"
                        name="next_due_on"
                        :invalid="Boolean(form.errors.next_due_on)"
                    />
                </FormField>

                <fieldset class="sm:col-span-2 lg:col-span-4">
                    <legend class="mb-2 text-sm font-medium text-foreground">
                        {{ labels.withdrawal_applies_to }}
                    </legend>
                    <div class="flex flex-wrap gap-4">
                        <Checkbox
                            v-for="option in withdrawalOptions"
                            :key="option.value"
                            :label="option.label"
                            :model-value="form.withdrawal_applies_to.includes(option.value)"
                            @update:model-value="toggleWithdrawal(option.value, $event)"
                        />
                    </div>
                    <p
                        v-if="withdrawalError"
                        class="mt-1 text-xs font-medium text-destructive"
                        role="alert"
                    >
                        {{ withdrawalError }}
                    </p>
                </fieldset>

                <div class="sm:col-span-2 lg:col-span-4">
                    <FormField :label="labels.notes" for-id="treatment-notes" :error="form.errors.notes">
                        <TextArea
                            id="treatment-notes"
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
            <template #cell-item_name="{ row }">
                {{ row.item_name ?? '—' }}
            </template>
            <template #cell-kind_label="{ row }">
                {{ row.kind_label ?? '—' }}
            </template>
            <template #cell-withdrawal_until="{ row }">
                <template v-if="row.withdrawal_until">
                    <div>{{ row.withdrawal_until }}</div>
                    <div v-if="row.withdrawal_labels.length > 0" class="text-xs text-muted-foreground">
                        {{ row.withdrawal_labels.join(', ') }}
                    </div>
                </template>
                <span v-else>—</span>
            </template>
            <template #cell-next_due_on="{ row }">
                {{ row.next_due_on ?? '—' }}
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
                    :cancel-label="labels.reset"
                    :minlength="3"
                />
            </template>
        </DataTable>
    </section>

    <div class="mt-4">
        <Pagination :paginator="records" :previous-label="labels.previous" :next-label="labels.next" />
    </div>
</template>
