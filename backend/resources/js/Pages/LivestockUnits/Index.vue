<script setup lang="ts">
import ShadButton from '@/components/ui/button/Button.vue';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AdminLayout from '@/layouts/AdminLayout.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import DataTable from '@/components/app/DataTable.vue';
import Pagination from '@/components/app/Pagination.vue';
import Select from '@/components/app/Select.vue';
import type { Paginator, TableColumn } from '@/types';

defineOptions({ layout: AdminLayout });

interface UnitRow {
    id: number;
    code: string;
    tag_no: string | null;
    tracking_mode: string;
    tracking_mode_label: string;
    species_label: string;
    shed_name: string | null;
    pond_name: string | null;
    status: string;
    status_label: string;
    quantity: string;
    started_on: string | null;
    show_url: string;
}

const props = defineProps<{
    title: string;
    filters: { sector: string; status: string; species_id: number | null };
    options: {
        sectors: Record<string, string>;
        statuses: Record<string, string>;
        species: Record<string, string>;
    };
    records: Paginator<UnitRow>;
    can: { manage: boolean };
    urls: { index: string; create: string };
    labels: Record<string, string>;
}>();

const sector = ref(props.filters.sector ?? '');
const status = ref(props.filters.status ?? '');
const speciesId = ref(props.filters.species_id === null ? '' : String(props.filters.species_id));
const loading = ref(false);
let filterTimer: ReturnType<typeof setTimeout> | undefined;

const columns = computed<TableColumn[]>(() => [
    { key: 'code', label: props.labels.code },
    { key: 'tracking_mode_label', label: props.labels.tracking_mode },
    { key: 'species_label', label: props.labels.species },
    { key: 'status_label', label: props.labels.status },
    { key: 'quantity', label: props.labels.quantity },
    { key: 'started_on', label: props.labels.started_on },
    { key: 'actions', label: props.labels.actions },
]);

const sectorOptions = computed(() =>
    Object.entries(props.options.sectors).map(([value, label]) => ({ value, label })),
);
const statusOptions = computed(() =>
    Object.entries(props.options.statuses).map(([value, label]) => ({ value, label })),
);
const speciesOptions = computed(() =>
    Object.entries(props.options.species).map(([value, label]) => ({ value, label })),
);

function queryParams(): Record<string, string> {
    const params: Record<string, string> = {};

    if (sector.value) {
        params.sector = sector.value;
    }

    if (status.value) {
        params.status = status.value;
    }

    if (speciesId.value) {
        params.species_id = speciesId.value;
    }

    return params;
}

function loadFilters(): void {
    loading.value = true;

    router.get(props.urls.index, queryParams(), {
        preserveState: true,
        replace: true,
        onFinish: () => {
            loading.value = false;
        },
    });
}

function submitFilters(): void {
    if (filterTimer) {
        clearTimeout(filterTimer);
    }

    loadFilters();
}

function resetFilters(): void {
    if (filterTimer) {
        clearTimeout(filterTimer);
    }

    sector.value = '';
    status.value = '';
    speciesId.value = '';
    loadFilters();
}

function scheduleFilters(): void {
    if (filterTimer) {
        clearTimeout(filterTimer);
    }

    const current: Record<string, string> = {
        sector: props.filters.sector ?? '',
        status: props.filters.status ?? '',
        species_id: props.filters.species_id === null ? '' : String(props.filters.species_id),
    };

    if (
        sector.value === current.sector &&
        status.value === current.status &&
        speciesId.value === current.species_id
    ) {
        return;
    }

    filterTimer = setTimeout(loadFilters, 300);
}

watch([sector, status, speciesId], scheduleFilters);

watch(
    () => props.filters,
    (filters) => {
        const nextSector = filters.sector ?? '';
        const nextStatus = filters.status ?? '';
        const nextSpecies = filters.species_id === null ? '' : String(filters.species_id);

        if (sector.value !== nextSector) {
            sector.value = nextSector;
        }
        if (status.value !== nextStatus) {
            status.value = nextStatus;
        }
        if (speciesId.value !== nextSpecies) {
            speciesId.value = nextSpecies;
        }
    },
    { deep: true },
);

onBeforeUnmount(() => {
    if (filterTimer) {
        clearTimeout(filterTimer);
    }
});

function statusClass(value: string): string {
    if (value === 'running') {
        return 'bg-success-soft text-success-soft-foreground';
    }

    if (value === 'partially_sold') {
        return 'bg-warning-soft text-warning-soft-foreground';
    }

    return 'bg-muted text-muted-foreground';
}
</script>

<template>
    <Head :title="title" />
    <PageHeader :title="title">
        <template #actions>
            <Link
                v-if="can.manage"
                :href="urls.create"
                class="inline-flex items-center justify-center rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-primary-foreground shadow-sm transition-colors hover:bg-primary/90"
            >
                {{ labels.new }}
            </Link>
        </template>
    </PageHeader>

    <form class="mb-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4" role="search" @submit.prevent="submitFilters">
        <label class="block space-y-1.5">
            <span class="text-sm font-medium text-foreground">{{ labels.sector }}</span>
            <Select v-model="sector" :options="sectorOptions" :placeholder="labels.none" />
        </label>
        <label class="block space-y-1.5">
            <span class="text-sm font-medium text-foreground">{{ labels.status }}</span>
            <Select v-model="status" :options="statusOptions" :placeholder="labels.none" />
        </label>
        <label class="block space-y-1.5">
            <span class="text-sm font-medium text-foreground">{{ labels.species }}</span>
            <Select v-model="speciesId" :options="speciesOptions" :placeholder="labels.none" />
        </label>
        <div class="flex items-end gap-2">
            <ShadButton
                type="submit"
                class="rounded-lg border border-border bg-card px-3 py-2 text-sm font-medium text-foreground hover:bg-accent"
            >
                {{ labels.filter }}
            </ShadButton>
            <ShadButton
                type="button"
                class="rounded-lg border border-border bg-card px-3 py-2 text-sm font-medium text-foreground hover:bg-accent"
                @click="resetFilters"
            >
                {{ labels.reset }}
            </ShadButton>
        </div>
    </form>

    <DataTable :columns="columns" :rows="records.data" :loading="loading" :empty="labels.no_records">
        <template #cell-code="{ row }">
            <Link :href="row.show_url" class="font-medium text-primary hover:underline">{{ row.code }}</Link>
            <div v-if="row.tag_no" class="text-xs text-muted-foreground">{{ row.tag_no }}</div>
        </template>
        <template #cell-species_label="{ row }">
            {{ row.species_label }}
            <div v-if="row.shed_name" class="text-xs text-muted-foreground">{{ row.shed_name }}</div>
            <div v-if="row.pond_name" class="text-xs text-muted-foreground">{{ row.pond_name }}</div>
        </template>
        <template #cell-status_label="{ row }">
            <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium" :class="statusClass(row.status)">
                {{ row.status_label }}
            </span>
        </template>
        <template #cell-actions="{ row }">
            <Link
                :href="row.show_url"
                class="rounded-lg border border-border bg-card px-3 py-1.5 text-sm font-medium text-foreground hover:bg-accent"
            >
                {{ labels.view }}
            </Link>
        </template>
    </DataTable>

    <div class="mt-4">
        <Pagination :paginator="records" :previous-label="labels.previous" :next-label="labels.next" />
    </div>
</template>
