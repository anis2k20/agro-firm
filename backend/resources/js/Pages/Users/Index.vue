<script setup lang="ts">
import ShadButton from '@/components/ui/button/Button.vue';
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AdminLayout from '@/layouts/AdminLayout.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import DataTable from '@/components/app/DataTable.vue';
import Pagination from '@/components/app/Pagination.vue';
import ConfirmDialog from '@/components/app/ConfirmDialog.vue';
import type { Paginator, TableColumn } from '@/types';

defineOptions({ layout: AdminLayout });

interface UserRow {
    id: number;
    name: string;
    email: string;
    role: string | null;
    role_label: string;
    locale: string;
    locale_label: string;
    is_active: boolean;
    edit_url?: string;
    destroy_url?: string;
}

const props = defineProps<{
    title: string;
    records: Paginator<UserRow>;
    can: { create: boolean; update: boolean; delete: boolean };
    urls: { index: string; create: string };
    labels: Record<string, string>;
}>();

const deleteTarget = ref<UserRow | null>(null);
const deleting = ref(false);

const columns = computed<TableColumn[]>(() => [
    { key: 'name', label: props.labels.name },
    { key: 'email', label: props.labels.email },
    { key: 'role_label', label: props.labels.role },
    { key: 'locale_label', label: props.labels.locale },
    { key: 'status', label: props.labels.status },
    { key: 'actions', label: props.labels.actions },
]);

function confirmDelete(): void {
    const target = deleteTarget.value;
    if (!target?.destroy_url || deleting.value) return;
    const url = target.destroy_url;
    deleting.value = true;
    router.delete(url, {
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
                v-if="can.create"
                :href="urls.create"
                class="inline-flex items-center justify-center rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-primary-foreground shadow-sm hover:bg-primary/90"
            >
                {{ labels.new }}
            </Link>
        </template>
    </PageHeader>

    <DataTable :columns="columns" :rows="records.data" :empty="labels.no_records">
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
                    v-if="can.update && row.edit_url"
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
