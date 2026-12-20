<script setup lang="ts">
import ShadButton from '@/components/ui/button/Button.vue';
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AdminLayout from '@/layouts/AdminLayout.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import DataTable from '@/components/app/DataTable.vue';
import Pagination from '@/components/app/Pagination.vue';
import TextInput from '@/components/app/TextInput.vue';
import ConfirmDialog from '@/components/app/ConfirmDialog.vue';
import type { Paginator, TableColumn } from '@/types';

defineOptions({ layout: AdminLayout });

interface CustomerRow {
    id: number;
    name: string;
    phone: string | null;
    address: string | null;
    is_active: boolean;
    credit_limit?: string;
    show_url: string;
    edit_url?: string;
    destroy_url?: string;
}

const props = defineProps<{
    title: string;
    hint: string;
    filters: { q: string };
    records: Paginator<CustomerRow>;
    can: { manage: boolean; delete: boolean };
    urls: { index: string; create: string };
    labels: {
        new: string;
        search: string;
        reset: string;
        search_hint: string;
        empty: string;
        actions: string;
        edit: string;
        delete: string;
        cancel: string;
        confirm_delete: string;
        active: string;
        inactive: string;
        status: string;
        name: string;
        phone: string;
        address: string;
        previous: string;
        next: string;
        credit_limit?: string;
    };
}>();

const search = ref(props.filters.q ?? '');
const loading = ref(false);
const deleteTarget = ref<CustomerRow | null>(null);
const deleting = ref(false);

const columns = computed<TableColumn[]>(() => {
    const result: TableColumn[] = [
        { key: 'name', label: props.labels.name },
        { key: 'phone', label: props.labels.phone },
        { key: 'address', label: props.labels.address },
    ];

    if (props.labels.credit_limit) {
        result.push({ key: 'credit_limit', label: props.labels.credit_limit });
    }

    result.push({ key: 'status', label: props.labels.status });

    if (props.can.manage) {
        result.push({ key: 'actions', label: props.labels.actions });
    }

    return result;
});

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

function confirmDelete(): void {
    const target = deleteTarget.value;

    if (!target?.destroy_url || deleting.value) {
        return;
    }

    deleting.value = true;
    router.delete(target.destroy_url, {
        preserveScroll: true,
        onFinish: () => {
            deleting.value = false;
            deleteTarget.value = null;
        },
    });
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

    <p class="-mt-3 mb-4 text-sm text-muted-foreground">{{ hint }}</p>

    <form class="mb-4 flex flex-wrap items-center gap-2" role="search" @submit.prevent="submitSearch">
        <label class="sr-only" for="customer-search">{{ labels.search }}</label>
        <div class="w-full max-w-xs">
            <TextInput
                id="customer-search"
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
        <template #cell-name="{ row }">
            <Link :href="row.show_url" class="font-medium text-primary hover:underline">{{ row.name }}</Link>
        </template>
        <template #cell-phone="{ row }">
            {{ row.phone ?? '—' }}
        </template>
        <template #cell-address="{ row }">
            {{ row.address || '—' }}
        </template>
        <template #cell-credit_limit="{ row }">
            {{ row.credit_limit ?? '—' }}
        </template>
        <template #cell-status="{ row }">
            <span
                class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium"
                :class="
                    row.is_active
                        ? 'bg-success-soft text-success-soft-foreground'
                        : 'bg-muted text-muted-foreground'
                "
            >
                {{ row.is_active ? labels.active : labels.inactive }}
            </span>
        </template>
        <template #cell-actions="{ row }">
            <div class="flex flex-wrap items-center gap-2">
                <Link
                    v-if="can.manage && row.edit_url"
                    :href="row.edit_url"
                    class="rounded-lg border border-border bg-card px-3 py-1.5 text-sm font-medium text-foreground hover:bg-accent"
                >
                    {{ labels.edit }}
                </Link>
                <ShadButton
                    v-if="can.delete && row.destroy_url"
                    type="button"
                    class="rounded-lg bg-destructive px-3 py-1.5 text-sm font-medium text-destructive-foreground hover:bg-destructive/90"
                    @click="deleteTarget = row"
                >
                    {{ labels.delete }}
                </ShadButton>
            </div>
        </template>
    </DataTable>

    <div class="mt-4">
        <Pagination :paginator="records" :previous-label="labels.previous" :next-label="labels.next" />
    </div>

    <ConfirmDialog
        :show="deleteTarget !== null"
        :title="labels.delete"
        :message="labels.confirm_delete"
        :confirm-label="labels.delete"
        :cancel-label="labels.cancel"
        :processing="deleting"
        destructive
        @confirm="confirmDelete"
        @cancel="deleteTarget = null"
    />
</template>
