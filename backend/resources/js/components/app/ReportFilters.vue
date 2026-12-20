<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import TextInput from '@/components/app/TextInput.vue';
import Select from '@/components/app/Select.vue';
import type { ReportFilterLabels, ReportFilterOptions, ReportFilterValues } from '@/types/reports';

const props = defineProps<{
    action: string;
    exportUrl: string;
    filters: ReportFilterValues;
    fields: string[];
    options: ReportFilterOptions;
    labels: ReportFilterLabels;
}>();

function toOptions(source?: Record<string, string>): { value: string; label: string }[] {
    return Object.entries(source ?? {}).map(([value, label]) => ({ value, label }));
}

const sectorOptions = computed(() => toOptions(props.options.sectors));
const unitOptions = computed(() => toOptions(props.options.units));
const productOptions = computed(() => toOptions(props.options.products));
const itemTypeOptions = computed(() => toOptions(props.options.item_types));

const dateFrom = ref(props.filters.date_from ?? '');
const dateTo = ref(props.filters.date_to ?? '');
const sector = ref(props.filters.sector ?? '');
const unitId = ref(props.filters.unit_id === null ? '' : String(props.filters.unit_id));
const productId = ref(props.filters.product_id === null ? '' : String(props.filters.product_id));
const itemType = ref(props.filters.item_type ?? '');

watch(
    () => props.filters,
    (filters) => {
        dateFrom.value = filters.date_from ?? '';
        dateTo.value = filters.date_to ?? '';
        sector.value = filters.sector ?? '';
        unitId.value = filters.unit_id === null ? '' : String(filters.unit_id);
        productId.value = filters.product_id === null ? '' : String(filters.product_id);
        itemType.value = filters.item_type ?? '';
    },
    { deep: true },
);

function hasField(name: string): boolean {
    return props.fields.includes(name);
}

function submit(): void {
    const params: Record<string, string> = {};

    if (hasField('dates')) {
        if (dateFrom.value !== '') {
            params.date_from = dateFrom.value;
        }

        if (dateTo.value !== '') {
            params.date_to = dateTo.value;
        }
    }

    if (hasField('sector') && sector.value !== '') {
        params.sector = sector.value;
    }

    if (hasField('unit') && unitId.value !== '') {
        params.unit_id = unitId.value;
    }

    if (hasField('product') && productId.value !== '') {
        params.product_id = productId.value;
    }

    if (hasField('item_type') && itemType.value !== '') {
        params.item_type = itemType.value;
    }

    router.get(props.action, params, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}
</script>

<template>
    <form class="mb-4 flex flex-wrap items-end gap-3" role="search" @submit.prevent="submit">
        <label v-if="hasField('dates')" class="block space-y-1.5" for="report-date-from">
            <span class="text-sm font-medium text-foreground">{{ labels.date_from }}</span>
            <TextInput id="report-date-from" v-model="dateFrom" type="date" name="date_from" />
        </label>

        <label v-if="hasField('dates')" class="block space-y-1.5" for="report-date-to">
            <span class="text-sm font-medium text-foreground">{{ labels.date_to }}</span>
            <TextInput id="report-date-to" v-model="dateTo" type="date" name="date_to" />
        </label>

        <label v-if="hasField('sector')" class="block space-y-1.5" for="report-sector">
            <span class="text-sm font-medium text-foreground">{{ labels.sector }}</span>
            <Select id="report-sector" v-model="sector" :options="sectorOptions" :placeholder="labels.none" />
        </label>

        <label v-if="hasField('unit')" class="block space-y-1.5" for="report-unit">
            <span class="text-sm font-medium text-foreground">{{ labels.unit }}</span>
            <Select id="report-unit" v-model="unitId" :options="unitOptions" :placeholder="labels.none" />
        </label>

        <label v-if="hasField('product')" class="block space-y-1.5" for="report-product">
            <span class="text-sm font-medium text-foreground">{{ labels.product }}</span>
            <Select id="report-product" v-model="productId" :options="productOptions" :placeholder="labels.none" />
        </label>

        <label v-if="hasField('item_type')" class="block space-y-1.5" for="report-item-type">
            <span class="text-sm font-medium text-foreground">{{ labels.item_type }}</span>
            <Select id="report-item-type" v-model="itemType" :options="itemTypeOptions" :placeholder="labels.none" />
        </label>

        <div class="flex flex-wrap items-center gap-2">
            <button
                type="submit"
                class="rounded-lg border border-border bg-card px-3 py-2 text-sm font-medium text-foreground hover:bg-accent"
            >
                {{ labels.filter }}
            </button>
            <Link
                :href="action"
                class="rounded-lg border border-border bg-card px-3 py-2 text-sm font-medium text-foreground hover:bg-accent"
            >
                {{ labels.reset }}
            </Link>
            <a
                :href="exportUrl"
                class="inline-flex items-center justify-center rounded-lg bg-primary px-3 py-2 text-sm font-semibold text-primary-foreground shadow-sm transition-colors hover:bg-primary/90"
            >
                {{ labels.export }}
            </a>
        </div>
    </form>
</template>
