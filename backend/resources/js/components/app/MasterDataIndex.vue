<script setup lang="ts">
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import PageHeader from '@/components/app/PageHeader.vue';
import DataTable from '@/components/app/DataTable.vue';
import Pagination from '@/components/app/Pagination.vue';
import ConfirmDialog from '@/components/app/ConfirmDialog.vue';
import TextInput from '@/components/app/TextInput.vue';
import Badge from '@/components/ui/badge/Badge.vue';
import Button from '@/components/ui/button/Button.vue';
import type {
    MasterDataIndexProps,
    MasterDataRow,
    TableColumn,
} from '@/types';

const props = defineProps<MasterDataIndexProps>();

const search = ref<string>(props.filters.q);
const loading = ref(false);
const deleteTarget = ref<MasterDataRow | null>(null);
const deleting = ref(false);
let searchTimer: ReturnType<typeof setTimeout> | undefined;

const showActions = computed(() => props.can.update || props.can.delete);

const tableColumns = computed<TableColumn[]>(() =>
    showActions.value ? [...props.columns, { key: 'actions', label: props.labels.actions }] : [...props.columns],
);

function loadSearch(): void {
    const q = search.value.trim();

    loading.value = true;

    router.get(props.urls.index, q === '' ? {} : { q }, {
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

watch(search, () => {
    if (searchTimer) {
        clearTimeout(searchTimer);
    }

    if (search.value.trim() === props.filters.q) {
        return;
    }

    searchTimer = setTimeout(loadSearch, 300);
});

watch(
    () => props.filters.q,
    (q) => {
        if (q !== search.value) {
            search.value = q;
        }
    },
);

onBeforeUnmount(() => {
    if (searchTimer) {
        clearTimeout(searchTimer);
    }
});

function displayText(value: unknown): string {
    if (value === null || value === undefined || value === '') {
        return '—';
    }

    return String(value);
}

function enumLabel(value: unknown): string {
    if (value === null || value === undefined || value === '') {
        return '—';
    }

    const key = String(value);

    return props.enumLabels[key] ?? key;
}

function boolLabel(value: unknown): string {
    return value ? props.labels.active : props.labels.inactive;
}

function askDelete(row: MasterDataRow): void {
    if (!row.destroy_url) {
        return;
    }

    deleteTarget.value = row;
}

function cancelDelete(): void {
    if (deleting.value) {
        return;
    }

    deleteTarget.value = null;
}

function confirmDelete(): void {
    const target = deleteTarget.value;

    if (!target?.destroy_url || deleting.value) {
        return;
    }

    const destroyUrl = target.destroy_url;

    deleting.value = true;

    router.delete(destroyUrl, {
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
        <Button
                v-if="can.create"
            as-child
            size="lg"
            >
            <Link :href="urls.create">{{ labels.new }}</Link>
        </Button>
        </template>
    </PageHeader>

    <form class="mb-4 flex flex-wrap items-center gap-2" role="search" novalidate @submit.prevent="submitSearch">
        <div class="w-full max-w-xs">
            <TextInput
                v-model="search"
                type="search"
                name="q"
                :maxlength="100"
                :aria-label="labels.search"
                :placeholder="labels.search"
            />
        </div>
        <Button
            type="submit"
            variant="outline"
        >
            {{ labels.search }}
        </Button>
    </form>

    <DataTable :columns="tableColumns" :rows="records.data" :loading="loading" :empty="labels.no_records">
        <template
            v-for="column in columns"
            :key="column.key"
            #[`cell-${column.key}`]="{ value }"
        >
            <Badge
                v-if="column.type === 'bool'"
                variant="outline"
                :class="
                    value
                        ? 'border-success bg-success-soft text-success-soft-foreground'
                        : 'bg-muted text-muted-foreground'
                "
            >
                {{ boolLabel(value) }}
            </Badge>
            <span v-else>{{ column.type === 'enum' ? enumLabel(value) : displayText(value) }}</span>
        </template>
        <template v-if="showActions" #cell-actions="{ row }">
            <div class="flex flex-wrap items-center gap-2">
                <Button
                    v-if="can.update && row.edit_url"
                    as-child
                    variant="outline"
                    size="sm"
                >
                    <Link :href="row.edit_url">{{ labels.edit }}</Link>
                </Button>
                <Button
                    v-if="can.delete && row.destroy_url"
                    type="button"
                    variant="destructive"
                    size="sm"
                    @click="askDelete(row)"
                >
                    {{ labels.delete }}
                </Button>
            </div>
        </template>
    </DataTable>

    <div class="mt-4">
        <Pagination
            :paginator="records"
            :previous-label="labels.previous"
            :next-label="labels.next"
        />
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
        @cancel="cancelDelete"
    />
</template>
