<script setup lang="ts">
import ShadButton from '@/components/ui/button/Button.vue';
import ShadCard from '@/components/ui/card/Card.vue';
import { computed, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/layouts/AdminLayout.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import DataTable from '@/components/app/DataTable.vue';
import Pagination from '@/components/app/Pagination.vue';
import FormField from '@/components/app/FormField.vue';
import TextInput from '@/components/app/TextInput.vue';
import Select from '@/components/app/Select.vue';
import type { Paginator, TableColumn } from '@/types';

defineOptions({ layout: AdminLayout });

interface VaccineScheduleRow {
    id: number;
    livestock_unit_code: string | null;
    unit_show_url: string | null;
    title: string;
    item_name: string | null;
    due_on: string | null;
    status: string;
    status_label: string;
    status_url?: string;
}

const props = defineProps<{
    title: string;
    hint: string;
    options: {
        units: Record<string, string>;
        items: Record<string, string>;
    };
    records: Paginator<VaccineScheduleRow>;
    today: string;
    can: { manage: boolean };
    urls: { index: string; store: string };
    labels: {
        new: string;
        list_title: string;
        empty: string;
        unit: string;
        item: string;
        title: string;
        due_on: string;
        status: string;
        mark_done: string;
        mark_skipped: string;
        no_item: string;
        actions: string;
        save: string;
        none: string;
        previous: string;
        next: string;
    };
}>();

const unitOptions = computed(() =>
    Object.entries(props.options.units).map(([value, label]) => ({ value, label })),
);
const itemOptions = computed(() =>
    Object.entries(props.options.items).map(([value, label]) => ({ value, label })),
);

const columns = computed<TableColumn[]>(() => {
    const result: TableColumn[] = [
        { key: 'livestock_unit_code', label: props.labels.unit },
        { key: 'title', label: props.labels.title },
        { key: 'item_name', label: props.labels.item },
        { key: 'due_on', label: props.labels.due_on },
        { key: 'status', label: props.labels.status },
    ];

    if (props.can.manage) {
        result.push({ key: 'actions', label: props.labels.actions });
    }

    return result;
});

const form = useForm({
    livestock_unit_id: '',
    item_id: '',
    title: '',
    due_on: props.today,
});

const processingId = ref<number | null>(null);

function submit(): void {
    form.post(props.urls.store, {
        preserveScroll: true,
        onSuccess: () => {
            form.reset('title', 'item_id');
        },
    });
}

function updateStatus(row: VaccineScheduleRow, status: 'done' | 'skipped'): void {
    if (!row.status_url || processingId.value !== null) {
        return;
    }

    processingId.value = row.id;

    router.post(
        row.status_url,
        { status },
        {
            preserveScroll: true,
            preserveState: true,
            onFinish: () => {
                processingId.value = null;
            },
        },
    );
}

function statusClass(status: string): string {
    if (status === 'done') {
        return 'bg-success-soft text-success-soft-foreground';
    }

    if (status === 'skipped') {
        return 'bg-muted text-muted-foreground';
    }

    return 'bg-warning-soft text-warning-soft-foreground';
}
</script>

<template>
    <Head :title="title" />
    <PageHeader :title="title" />
    <p class="-mt-3 mb-4 text-sm text-muted-foreground">{{ hint }}</p>

    <ShadCard as="section" v-if="can.manage" class="mb-4 rounded-xl border border-border bg-card p-5 shadow-sm block ring-0 gap-0 overflow-visible">
        <h2 class="mb-4 text-lg font-semibold text-foreground">{{ labels.new }}</h2>

        <form class="space-y-4" novalidate @submit.prevent="submit">
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <FormField
                    :label="labels.unit"
                    for-id="schedule-unit"
                    :error="form.errors.livestock_unit_id"
                    required
                >
                    <Select
                        id="schedule-unit"
                        v-model="form.livestock_unit_id"
                        :options="unitOptions"
                        :placeholder="labels.none"
                        :invalid="Boolean(form.errors.livestock_unit_id)"
                    />
                </FormField>

                <FormField :label="labels.item" for-id="schedule-item" :error="form.errors.item_id">
                    <Select
                        id="schedule-item"
                        v-model="form.item_id"
                        :options="itemOptions"
                        :placeholder="labels.no_item"
                        :invalid="Boolean(form.errors.item_id)"
                    />
                </FormField>

                <FormField :label="labels.title" for-id="schedule-title" :error="form.errors.title" required>
                    <TextInput
                        id="schedule-title"
                        v-model="form.title"
                        name="title"
                        maxlength="150"
                        required
                        :invalid="Boolean(form.errors.title)"
                    />
                </FormField>

                <FormField :label="labels.due_on" for-id="schedule-due-on" :error="form.errors.due_on" required>
                    <TextInput
                        id="schedule-due-on"
                        v-model="form.due_on"
                        type="date"
                        name="due_on"
                        required
                        :invalid="Boolean(form.errors.due_on)"
                    />
                </FormField>
            </div>

            <ShadButton
                type="submit"
                class="inline-flex items-center justify-center rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-primary-foreground shadow-sm transition-colors hover:bg-primary/90 disabled:cursor-not-allowed disabled:opacity-60"
                :disabled="form.processing"
            >
                {{ labels.save }}
            </ShadButton>
        </form>
    </ShadCard>

    <section>
        <h2 class="mb-3 text-lg font-semibold text-foreground">{{ labels.list_title }}</h2>

        <DataTable :columns="columns" :rows="records.data" :empty="labels.empty">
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
            <template #cell-due_on="{ row }">
                {{ row.due_on ?? '—' }}
            </template>
            <template #cell-status="{ row }">
                <span
                    class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium"
                    :class="statusClass(row.status)"
                >
                    {{ row.status_label }}
                </span>
            </template>
            <template #cell-actions="{ row }">
                <div v-if="row.status_url" class="flex flex-wrap items-center gap-2">
                    <ShadButton
                        type="button"
                        class="rounded-lg bg-primary px-3 py-1.5 text-sm font-medium text-primary-foreground hover:bg-primary/90 disabled:opacity-60"
                        :disabled="processingId === row.id"
                        @click="updateStatus(row, 'done')"
                    >
                        {{ labels.mark_done }}
                    </ShadButton>
                    <ShadButton
                        type="button"
                        class="rounded-lg border border-border bg-card px-3 py-1.5 text-sm font-medium text-foreground hover:bg-accent disabled:opacity-60"
                        :disabled="processingId === row.id"
                        @click="updateStatus(row, 'skipped')"
                    >
                        {{ labels.mark_skipped }}
                    </ShadButton>
                </div>
            </template>
        </DataTable>
    </section>

    <div class="mt-4">
        <Pagination :paginator="records" :previous-label="labels.previous" :next-label="labels.next" />
    </div>
</template>
