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

interface FeedingRow {
    id: number;
    fed_on: string | null;
    livestock_unit_code: string | null;
    unit_show_url: string | null;
    item_name: string | null;
    quantity: string;
    unit_cost?: string;
    total_cost?: string;
    notes: string | null;
    is_voided: boolean;
    void_reason: string | null;
    voided_at: string | null;
    void_url?: string;
}

interface FeedingLabels {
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
    date: string;
    unit: string;
    item: string;
    quantity: string;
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
    };
    records: Paginator<FeedingRow>;
    today: string;
    can: { manage: boolean; void: boolean; see_costs: boolean };
    urls: { index: string; store: string };
    labels: FeedingLabels;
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

const columns = computed<TableColumn[]>(() => {
    const result: TableColumn[] = [
        { key: 'fed_on', label: props.labels.date },
        { key: 'livestock_unit_code', label: props.labels.unit },
        { key: 'item_name', label: props.labels.item },
        { key: 'quantity', label: props.labels.quantity },
    ];

    if (props.can.see_costs) {
        result.push(
            { key: 'unit_cost', label: props.labels.unit_cost ?? '' },
            { key: 'total_cost', label: props.labels.total_cost ?? '' },
        );
    }

    result.push(
        { key: 'notes', label: props.labels.notes },
        { key: 'status', label: props.labels.status },
    );

    if (props.can.void) {
        result.push({ key: 'actions', label: props.labels.actions });
    }

    return result;
});

const form = useForm({
    fed_on: props.today,
    livestock_unit_id: selectedUnit.value,
    item_id: '',
    quantity: '',
    notes: '',
});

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
            form.reset('item_id', 'quantity', 'notes');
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
                <FormField :label="labels.date" for-id="feeding-fed-on" :error="form.errors.fed_on" required>
                    <TextInput
                        id="feeding-fed-on"
                        v-model="form.fed_on"
                        type="date"
                        name="fed_on"
                        :max="today"
                        required
                        :invalid="Boolean(form.errors.fed_on)"
                    />
                </FormField>

                <FormField
                    :label="labels.unit"
                    for-id="feeding-unit"
                    :error="form.errors.livestock_unit_id"
                    required
                >
                    <Select
                        id="feeding-unit"
                        v-model="form.livestock_unit_id"
                        :options="unitOptions"
                        :placeholder="labels.none"
                        :invalid="Boolean(form.errors.livestock_unit_id)"
                    />
                </FormField>

                <FormField
                    :label="labels.item"
                    for-id="feeding-item"
                    :error="form.errors.item_id"
                    required
                >
                    <Select
                        id="feeding-item"
                        v-model="form.item_id"
                        :options="itemOptions"
                        :placeholder="labels.none"
                        :invalid="Boolean(form.errors.item_id)"
                    />
                </FormField>

                <FormField
                    :label="labels.quantity"
                    for-id="feeding-quantity"
                    :error="form.errors.quantity"
                    required
                >
                    <TextInput
                        id="feeding-quantity"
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
                    <FormField :label="labels.notes" for-id="feeding-notes" :error="form.errors.notes">
                        <TextArea
                            id="feeding-notes"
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
