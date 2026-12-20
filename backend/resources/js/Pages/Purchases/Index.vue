<script setup lang="ts">
import ShadButton from '@/components/ui/button/Button.vue';
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AdminLayout from '@/layouts/AdminLayout.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import DataTable from '@/components/app/DataTable.vue';
import Pagination from '@/components/app/Pagination.vue';
import TextInput from '@/components/app/TextInput.vue';
import type { Paginator, TableColumn } from '@/types';

defineOptions({ layout: AdminLayout });

interface PurchaseRow {
    id: number;
    purchase_no: string;
    supplier_name: string | null;
    purchased_on: string | null;
    items_count: number;
    total: string;
    paid_amount: string;
    is_voided: boolean;
    show_url: string;
}

const props = defineProps<{
    title: string;
    filters: { q: string };
    records: Paginator<PurchaseRow>;
    can: { create: boolean };
    urls: { index: string; create: string };
    labels: {
        new: string;
        search: string;
        reset: string;
        purchase_no: string;
        supplier: string;
        purchased_on: string;
        item: string;
        total: string;
        paid_amount: string;
        status: string;
        voided: string;
        active: string;
        actions: string;
        view: string;
        no_records: string;
        previous: string;
        next: string;
    };
}>();

const search = ref(props.filters.q ?? '');
const loading = ref(false);

const columns = computed<TableColumn[]>(() => [
    { key: 'purchase_no', label: props.labels.purchase_no },
    { key: 'supplier_name', label: props.labels.supplier },
    { key: 'purchased_on', label: props.labels.purchased_on },
    { key: 'items_count', label: props.labels.item },
    { key: 'total', label: props.labels.total },
    { key: 'paid_amount', label: props.labels.paid_amount },
    { key: 'status', label: props.labels.status },
    { key: 'actions', label: props.labels.actions },
]);

function submitSearch(): void {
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

function resetSearch(): void {
    search.value = '';
    submitSearch();
}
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

    <form class="mb-4 flex flex-wrap items-center gap-2" role="search" @submit.prevent="submitSearch">
        <label class="sr-only" for="purchase-search">{{ labels.search }}</label>
        <div class="w-full max-w-xs">
            <TextInput
                id="purchase-search"
                v-model="search"
                type="search"
                name="q"
                maxlength="30"
                :placeholder="labels.search"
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

    <DataTable :columns="columns" :rows="records.data" :loading="loading" :empty="labels.no_records">
        <template #cell-purchase_no="{ row }">
            <Link :href="row.show_url" class="font-medium text-primary hover:underline">{{ row.purchase_no }}</Link>
        </template>
        <template #cell-supplier_name="{ row }">
            {{ row.supplier_name ?? '—' }}
        </template>
        <template #cell-purchased_on="{ row }">
            {{ row.purchased_on ?? '—' }}
        </template>
        <template #cell-status="{ row }">
            <span
                v-if="row.is_voided"
                class="inline-flex items-center rounded-full bg-muted px-2 py-0.5 text-xs font-medium text-muted-foreground"
            >
                {{ labels.voided }}
            </span>
            <span
                v-else
                class="inline-flex items-center rounded-full bg-success-soft px-2 py-0.5 text-xs font-medium text-success-soft-foreground"
            >
                {{ labels.active }}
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
