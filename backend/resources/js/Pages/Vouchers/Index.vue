<script setup lang="ts">
import ShadButton from '@/components/ui/button/Button.vue';
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AdminLayout from '@/layouts/AdminLayout.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import DataTable from '@/components/app/DataTable.vue';
import Pagination from '@/components/app/Pagination.vue';
import TextInput from '@/components/app/TextInput.vue';
import Select from '@/components/app/Select.vue';
import type { Paginator, TableColumn } from '@/types';

defineOptions({ layout: AdminLayout });

interface VoucherRow {
    id: number;
    code: string;
    customer_name: string | null;
    amount: string;
    balance: string;
    issued_on: string | null;
    expires_on: string | null;
    status: string;
    status_label: string;
    is_active: boolean;
    show_url: string;
}

const props = defineProps<{
    title: string;
    hint: string;
    filters: { q: string; status: string };
    options: { statuses: Record<string, string>
 };
    records: Paginator<VoucherRow>;
    can: { issue: boolean };
    urls: { index: string; create: string };
    labels: Record<string, string>;
}>();

const search = ref(props.filters.q ?? '');
const status = ref(props.filters.status ?? '');
const loading = ref(false);
let searchTimer: ReturnType<typeof setTimeout> | undefined;

const columns = computed<TableColumn[]>(() => [
    { key: 'code', label: props.labels.code },
    { key: 'customer_name', label: props.labels.customer },
    { key: 'amount', label: props.labels.amount },
    { key: 'balance', label: props.labels.balance },
    { key: 'issued_on', label: props.labels.issued_on },
    { key: 'expires_on', label: props.labels.expires_on },
    { key: 'status', label: props.labels.status },
    { key: 'actions', label: props.labels.actions },
]);

const statusOptions = computed(() =>
    Object.entries(props.options.statuses).map(([value, label]) => ({ value, label })),
);

function loadFilters(): void {
    const params: Record<string, string> = {};
    const query = search.value.trim();

    if (query !== '') {
        params.q = query;
    }

    if (status.value !== '') {
        params.status = status.value;
    }

    loading.value = true;
    router.get(props.urls.index, params, {
        preserveState: true,
        replace: true,
        onFinish: () => {
            loading.value = false;
        },
    });
}

function submitFilters(): void {
    if (searchTimer) {
        clearTimeout(searchTimer);
    }

    loadFilters();
}

function resetFilters(): void {
    if (searchTimer) {
        clearTimeout(searchTimer);
    }

    search.value = '';
    status.value = '';
    loadFilters();
}

function scheduleSearch(): void {
    if (searchTimer) {
        clearTimeout(searchTimer);
    }

    searchTimer = setTimeout(loadFilters, 300);
}
</script>

<template>
    <Head :title="title" />
    <PageHeader :title="title">
        <template #actions>
            <Link
                v-if="can.issue"
                :href="urls.create"
                class="inline-flex items-center justify-center rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-primary-foreground shadow-sm transition-colors hover:bg-primary/90"
            >
                {{ labels.new }}
            </Link>
        </template>
    </PageHeader>

    <p class="-mt-3 mb-4 text-sm text-muted-foreground">{{ hint }}</p>

    <form class="mb-4 flex flex-wrap items-end gap-2" role="search" @submit.prevent="submitFilters">
        <label class="block space-y-1.5" for="voucher-search">
            <span class="sr-only">{{ labels.search }}</span>
            <TextInput
                id="voucher-search"
                v-model="search"
                type="search"
                name="q"
                maxlength="100"
                :placeholder="labels.search_hint"
                @input="scheduleSearch"
            />
        </label>
        <label class="block space-y-1.5" for="voucher-status">
            <span class="sr-only">{{ labels.status }}</span>
            <Select id="voucher-status" v-model="status" :options="statusOptions" :placeholder="labels.none" />
        </label>
        <ShadButton
            type="submit"
            class="rounded-lg border border-border bg-card px-3 py-2 text-sm font-medium text-foreground hover:bg-accent"
        >
            {{ labels.search }}
        </ShadButton>
        <ShadButton
            v-if="filters.q !== '' || filters.status !== ''"
            type="button"
            class="rounded-lg border border-border bg-card px-3 py-2 text-sm font-medium text-foreground hover:bg-accent"
            @click="resetFilters"
        >
            {{ labels.reset }}
        </ShadButton>
    </form>

    <DataTable :columns="columns" :rows="records.data" :loading="loading" :empty="labels.empty">
        <template #cell-code="{ row }">
            <Link :href="row.show_url" class="font-medium text-primary hover:underline">{{ row.code }}</Link>
        </template>
        <template #cell-customer_name="{ row }">
            {{ row.customer_name ?? '—' }}
        </template>
        <template #cell-amount="{ row }">
            {{ row.amount }}
        </template>
        <template #cell-balance="{ row }">
            {{ row.balance }}
        </template>
        <template #cell-issued_on="{ row }">
            {{ row.issued_on ?? '—' }}
        </template>
        <template #cell-expires_on="{ row }">
            {{ row.expires_on ?? '—' }}
        </template>
        <template #cell-status="{ row }">
            <span
                class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium"
                :class="row.is_active ? 'bg-success-soft text-success-soft-foreground' : 'bg-muted text-muted-foreground'"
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
