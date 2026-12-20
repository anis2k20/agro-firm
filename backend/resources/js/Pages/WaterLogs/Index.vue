<script setup lang="ts">
import ShadButton from '@/components/ui/button/Button.vue';
import ShadCard from '@/components/ui/card/Card.vue';
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/layouts/AdminLayout.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import DataTable from '@/components/app/DataTable.vue';
import Pagination from '@/components/app/Pagination.vue';
import FormField from '@/components/app/FormField.vue';
import TextInput from '@/components/app/TextInput.vue';
import TextArea from '@/components/app/TextArea.vue';
import Select from '@/components/app/Select.vue';
import type { Paginator, TableColumn } from '@/types';

defineOptions({ layout: AdminLayout });

interface WaterLogRow {
    id: number;
    logged_on: string | null;
    pond_name: string | null;
    livestock_unit_code: string | null;
    unit_show_url: string | null;
    ph: string | null;
    temperature_c: string | null;
    dissolved_oxygen: string | null;
    notes: string | null;
    created_by_name: string | null;
}

const props = defineProps<{
    title: string;
    hint: string;
    options: {
        ponds: Record<string, string>;
        units: Record<string, string>;
    };
    records: Paginator<WaterLogRow>;
    today: string;
    can: { manage: boolean };
    urls: { index: string; store: string };
    labels: {
        quick_entry: string;
        record: string;
        list_title: string;
        empty: string;
        date: string;
        pond: string;
        unit: string;
        ph: string;
        temperature: string;
        dissolved_oxygen: string;
        notes: string;
        created_by: string;
        none: string;
        previous: string;
        next: string;
    };
}>();

function toOptions(source: Record<string, string>): { value: string; label: string }[] {
    return Object.entries(source).map(([value, label]) => ({ value, label }));
}

const pondOptions = computed(() => toOptions(props.options.ponds));
const unitOptions = computed(() => toOptions(props.options.units));

const columns = computed<TableColumn[]>(() => [
    { key: 'logged_on', label: props.labels.date },
    { key: 'pond_name', label: props.labels.pond },
    { key: 'livestock_unit_code', label: props.labels.unit },
    { key: 'ph', label: props.labels.ph },
    { key: 'temperature_c', label: props.labels.temperature },
    { key: 'dissolved_oxygen', label: props.labels.dissolved_oxygen },
    { key: 'notes', label: props.labels.notes },
    { key: 'created_by_name', label: props.labels.created_by },
]);

const form = useForm({
    logged_on: props.today,
    pond_id: '',
    livestock_unit_id: '',
    ph: '',
    temperature_c: '',
    dissolved_oxygen: '',
    notes: '',
});

function submit(): void {
    form.post(props.urls.store, {
        preserveScroll: true,
        onSuccess: () => {
            form.reset('livestock_unit_id', 'ph', 'temperature_c', 'dissolved_oxygen', 'notes');
        },
    });
}
</script>

<template>
    <Head :title="title" />
    <PageHeader :title="title" />
    <p class="-mt-3 mb-4 text-sm text-muted-foreground">{{ hint }}</p>

    <ShadCard as="section" v-if="can.manage" class="mb-4 rounded-xl border border-border bg-card p-5 shadow-sm block ring-0 gap-0 overflow-visible">
        <h2 class="mb-4 text-lg font-semibold text-foreground">{{ labels.quick_entry }}</h2>

        <form class="space-y-4" novalidate @submit.prevent="submit">
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <FormField :label="labels.date" for-id="water-logged-on" :error="form.errors.logged_on" required>
                    <TextInput
                        id="water-logged-on"
                        v-model="form.logged_on"
                        type="date"
                        name="logged_on"
                        :max="today"
                        required
                        :invalid="Boolean(form.errors.logged_on)"
                    />
                </FormField>

                <FormField :label="labels.pond" for-id="water-pond" :error="form.errors.pond_id" required>
                    <Select
                        id="water-pond"
                        v-model="form.pond_id"
                        :options="pondOptions"
                        :placeholder="labels.none"
                        :invalid="Boolean(form.errors.pond_id)"
                    />
                </FormField>

                <FormField :label="labels.unit" for-id="water-unit" :error="form.errors.livestock_unit_id">
                    <Select
                        id="water-unit"
                        v-model="form.livestock_unit_id"
                        :options="unitOptions"
                        :placeholder="labels.none"
                        :invalid="Boolean(form.errors.livestock_unit_id)"
                    />
                </FormField>

                <FormField :label="labels.ph" for-id="water-ph" :error="form.errors.ph">
                    <TextInput
                        id="water-ph"
                        v-model="form.ph"
                        type="number"
                        name="ph"
                        min="0"
                        max="14"
                        step="0.01"
                        inputmode="decimal"
                        :invalid="Boolean(form.errors.ph)"
                    />
                </FormField>

                <FormField :label="labels.temperature" for-id="water-temperature" :error="form.errors.temperature_c">
                    <TextInput
                        id="water-temperature"
                        v-model="form.temperature_c"
                        type="number"
                        name="temperature_c"
                        min="-50"
                        max="100"
                        step="0.1"
                        inputmode="decimal"
                        :invalid="Boolean(form.errors.temperature_c)"
                    />
                </FormField>

                <FormField
                    :label="labels.dissolved_oxygen"
                    for-id="water-do"
                    :error="form.errors.dissolved_oxygen"
                >
                    <TextInput
                        id="water-do"
                        v-model="form.dissolved_oxygen"
                        type="number"
                        name="dissolved_oxygen"
                        min="0"
                        max="99.99"
                        step="0.01"
                        inputmode="decimal"
                        :invalid="Boolean(form.errors.dissolved_oxygen)"
                    />
                </FormField>

                <div class="sm:col-span-2 lg:col-span-4">
                    <FormField :label="labels.notes" for-id="water-notes" :error="form.errors.notes">
                        <TextArea
                            id="water-notes"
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

        <DataTable :columns="columns" :rows="records.data" :empty="labels.empty">
            <template #cell-pond_name="{ row }">
                {{ row.pond_name ?? '—' }}
            </template>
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
            <template #cell-ph="{ row }">
                {{ row.ph ?? '—' }}
            </template>
            <template #cell-temperature_c="{ row }">
                {{ row.temperature_c ?? '—' }}
            </template>
            <template #cell-dissolved_oxygen="{ row }">
                {{ row.dissolved_oxygen ?? '—' }}
            </template>
            <template #cell-notes="{ row }">
                {{ row.notes || '—' }}
            </template>
            <template #cell-created_by_name="{ row }">
                {{ row.created_by_name ?? '—' }}
            </template>
        </DataTable>
    </section>

    <div class="mt-4">
        <Pagination :paginator="records" :previous-label="labels.previous" :next-label="labels.next" />
    </div>
</template>
