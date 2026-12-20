<script setup lang="ts">
import ShadButton from '@/components/ui/button/Button.vue';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AdminLayout from '@/layouts/AdminLayout.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import DataTable from '@/components/app/DataTable.vue';
import Pagination from '@/components/app/Pagination.vue';
import TextInput from '@/components/app/TextInput.vue';
import type { Paginator, TableColumn } from '@/types';

defineOptions({ layout: AdminLayout });

interface SaleRow {
    id: number;
    invoice_no: string;
    sold_on: string | null;
    customer_name: string | null;
    total: string;
    paid_total: string;
    due_amount: string;
    status: string;
    status_label: string;
    is_cancelled: boolean;
    show_url: string;
}

const props = defineProps<{
    title: string;
    hint: string;
    filters: { q: string };
    records: Paginator<SaleRow>;
    can: { create: boolean };
    urls: { index: string; create: string };
    labels: {
        new: string;
        search: string;
        reset: string;
        search_hint: string;
        empty: string;
        invoice_no: string;
        sold_on: string;
        customer: string;
        total: string;
        paid_total: string;
        due_amount: string;
        status: string;
        actions: string;
        view: string;
        walk_in: string;
        previous: string;
        next: string;
    };
}>();

const search = ref(props.filters.q ?? '');
const loading = ref(false);
let searchTimer: ReturnType<typeof setTimeout> | undefined;

const columns = computed<TableColumn[]>(() => [
    { key: 'invoice_no', label: props.labels.invoice_no },
    { key: 'sold_on', label: props.labels.sold_on },
    { key: 'customer_name', label: props.labels.customer },
    { key: 'total', label: props.labels.total },
    { key: 'paid_total', label: props.labels.paid_total },
    { key: 'due_amount', label: props.labels.due_amount },
    { key: 'status', label: props.labels.status },
    { key: 'actions', label: props.labels.actions },
]);

function loadSearch(): void {
    const query = search.value.trim();

    loading.value = true;
    router.get(props.urls.index, query === '' ? {} : { q: query }, {
        preserveState: true,
        replace: true,
        onFinish: () => {
            loading.value = false;
        },
    });
}

function submitSearch(): void {
    if (searchTimer) {
        clearTimeout(searchTimer);
    }

    loadSearch();
}

function resetSearch(): void {
    if (searchTimer) {
        clearTimeout(searchTimer);
    }

    search.value = '';
    loadSearch();
}

watch(search, () => {
    if (searchTimer) {
        clearTimeout(searchTimer);
    }

    searchTimer = setTimeout(loadSearch, 300);
});

watch(
    () => props.filters.q,
    (next) => {
        const value = next ?? '';

        if (search.value !== value) {
            search.value = value;
        }
    },
);

onBeforeUnmount(() => {
    if (searchTimer) {
        clearTimeout(searchTimer);
    }
});
</script>

<template>
    <Head :title="title" />
    <PageHeader :title="title">
        <template #actions>
            <Link
                v-if="can.create"
                :href="urls.create"
                class="inline-flex items-center justify-center rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-primary-foreground shadow-sm transition-colors hover:bg-primary/90"
            >
                {{ labels.new }}
            </Link>
        </template>
    </PageHeader>

    <p class="-mt-3 mb-4 text-sm text-muted-foreground">{{ hint }}</p>

    <form class="mb-4 flex flex-wrap items-center gap-2" role="search" @submit.prevent="submitSearch">
        <label class="sr-only" for="sale-search">{{ labels.search }}</label>
        <div class="w-full max-w-xs">
            <TextInput
                id="sale-search"
                v-model="search"
                type="search"
                name="q"
                maxlength="100"
                :placeholder="labels.search_hint"
            />
        </div>
        <ShadButton
            type="submit"
            class="rounded-lg border border-border bg-card px-3 py-2 text-sm font-medium text-foreground hover:bg-accent"
        >
            {{ labels.search }}
        </ShadButton>
        <ShadButton
            v-if="filters.q !== ''"
            type="button"
            class="rounded-lg border border-border bg-card px-3 py-2 text-sm font-medium text-foreground hover:bg-accent"
            @click="resetSearch"
        >
            {{ labels.reset }}
        </ShadButton>
    </form>

    <DataTable :columns="columns" :rows="records.data" :loading="loading" :empty="labels.empty">
        <template #cell-invoice_no="{ row }">
            <Link :href="row.show_url" class="font-medium text-primary hover:underline">{{ row.invoice_no }}</Link>
        </template>
        <template #cell-sold_on="{ row }">
            {{ row.sold_on ?? '—' }}
        </template>
        <template #cell-customer_name="{ row }">
            {{ row.customer_name ?? labels.walk_in }}
        </template>
        <template #cell-total="{ row }">
            {{ row.total }}
        </template>
        <template #cell-paid_total="{ row }">
            {{ row.paid_total }}
        </template>
        <template #cell-due_amount="{ row }">
            {{ row.due_amount }}
        </template>
        <template #cell-status="{ row }">
            <span
                class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium"
                :class="row.is_cancelled ? 'bg-muted text-muted-foreground' : 'bg-success-soft text-success-soft-foreground'"
            >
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
