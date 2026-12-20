<script setup lang="ts">
import ShadButton from '@/components/ui/button/Button.vue';
import ShadCard from '@/components/ui/card/Card.vue';
import { computed, watch } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/layouts/AdminLayout.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import FormField from '@/components/app/FormField.vue';
import TextInput from '@/components/app/TextInput.vue';
import TextArea from '@/components/app/TextArea.vue';
import Select from '@/components/app/Select.vue';
import Checkbox from '@/components/app/Checkbox.vue';

defineOptions({ layout: AdminLayout });

interface AllocationFormRow {
    sector: string;
    percent: string;
}

interface ExpenseForm {
    category: string;
    expense_date: string;
    amount: string;
    livestock_unit_id: string;
    description: string;
    is_shared: boolean;
    allocations: AllocationFormRow[];
}

const props = defineProps<{
    title: string;
    hint: string;
    options: {
        units: Record<string, string>;
        categories: Record<string, string>;
        sectors: Record<string, string>;
    };
    today: string;
    urls: { store: string; index: string };
    labels: {
        details: string;
        allocations: string;
        category: string;
        expense_date: string;
        amount: string;
        description: string;
        livestock_unit: string;
        is_shared: string;
        is_shared_hint: string;
        sector: string;
        percent: string;
        none: string;
        save: string;
        cancel: string;
        back: string;
    };
}>();

function toOptions(source: Record<string, string>): { value: string; label: string }[] {
    return Object.entries(source).map(([value, label]) => ({ value, label }));
}

const unitOptions = computed(() => toOptions(props.options.units));
const categoryOptions = computed(() => toOptions(props.options.categories));
const sectorOptions = computed(() => toOptions(props.options.sectors));

const form = useForm<ExpenseForm>({
    category: '',
    expense_date: props.today,
    amount: '',
    livestock_unit_id: '',
    description: '',
    is_shared: false,
    allocations: Object.keys(props.options.sectors).map((sector) => ({ sector, percent: '' })),
});

const errors = computed<Record<string, string | undefined>>(
    () => form.errors as unknown as Record<string, string | undefined>,
);

function allocationError(index: number, field: 'sector' | 'percent'): string | undefined {
    if (!form.is_shared) {
        return undefined;
    }

    const row = form.allocations[index];

    if (row === undefined || String(row.percent).trim() === '') {
        return undefined;
    }

    const submittedIndex = form.allocations
        .slice(0, index)
        .filter((item) => String(item.percent).trim() !== '').length;

    return errors.value[`allocations.${submittedIndex}.${field}`];
}

watch(
    () => form.is_shared,
    (shared) => {
        if (shared) {
            form.livestock_unit_id = '';
        }
    },
);

function submit(): void {
    form.transform((data) => ({
        category: data.category,
        expense_date: data.expense_date,
        amount: data.amount,
        description: data.description,
        livestock_unit_id: data.is_shared ? '' : data.livestock_unit_id,
        is_shared: data.is_shared,
        allocations: data.is_shared
            ? data.allocations
                  .filter((row) => String(row.percent).trim() !== '')
                  .map((row) => ({ sector: row.sector, percent: String(row.percent) }))
            : [],
    }));

    form.post(props.urls.store, { preserveScroll: true });
}
</script>

<template>
    <Head :title="title" />
    <PageHeader :title="title">
        <template #actions>
            <Link
                :href="urls.index"
                class="rounded-lg border border-border bg-card px-3 py-1.5 text-sm font-medium text-foreground hover:bg-accent"
            >
                {{ labels.back }}
            </Link>
        </template>
    </PageHeader>

    <p class="-mt-3 mb-4 text-sm text-muted-foreground">{{ hint }}</p>

    <ShadCard as="div" class="max-w-4xl rounded-xl border border-border bg-card p-6 shadow-sm block ring-0 gap-0 overflow-visible">
        <form class="space-y-6" novalidate @submit.prevent="submit">
            <section class="space-y-4">
                <h2 class="text-base font-semibold text-foreground">{{ labels.details }}</h2>

                <div class="grid gap-4 sm:grid-cols-2">
                    <FormField
                        :label="labels.category"
                        for-id="expense-category"
                        :error="form.errors.category"
                        required
                    >
                        <Select
                            id="expense-category"
                            v-model="form.category"
                            :options="categoryOptions"
                            :placeholder="labels.none"
                            :invalid="Boolean(form.errors.category)"
                        />
                    </FormField>

                    <FormField
                        :label="labels.expense_date"
                        for-id="expense-date"
                        :error="form.errors.expense_date"
                        required
                    >
                        <TextInput
                            id="expense-date"
                            v-model="form.expense_date"
                            type="date"
                            name="expense_date"
                            :max="today"
                            required
                            :invalid="Boolean(form.errors.expense_date)"
                        />
                    </FormField>

                    <FormField
                        :label="labels.amount"
                        for-id="expense-amount"
                        :error="form.errors.amount"
                        required
                    >
                        <TextInput
                            id="expense-amount"
                            v-model="form.amount"
                            type="number"
                            name="amount"
                            min="0"
                            step="0.01"
                            inputmode="decimal"
                            required
                            :invalid="Boolean(form.errors.amount)"
                        />
                    </FormField>

                    <div v-show="!form.is_shared">
                        <FormField
                            :label="labels.livestock_unit"
                            for-id="expense-unit"
                            :error="form.errors.livestock_unit_id"
                        >
                            <Select
                                id="expense-unit"
                                v-model="form.livestock_unit_id"
                                :options="unitOptions"
                                :placeholder="labels.none"
                                :disabled="form.is_shared"
                                :invalid="Boolean(form.errors.livestock_unit_id)"
                            />
                        </FormField>
                    </div>

                    <div class="sm:col-span-2">
                        <FormField
                            :label="labels.description"
                            for-id="expense-description"
                            :error="form.errors.description"
                            required
                        >
                            <TextArea
                                id="expense-description"
                                v-model="form.description"
                                name="description"
                                :rows="3"
                                maxlength="2000"
                                required
                                :invalid="Boolean(form.errors.description)"
                            />
                        </FormField>
                    </div>

                    <div class="space-y-1.5 sm:col-span-2">
                        <Checkbox id="expense-is-shared" v-model="form.is_shared" :label="labels.is_shared" />
                        <p class="text-xs text-muted-foreground">{{ labels.is_shared_hint }}</p>
                        <p v-if="form.errors.is_shared" class="text-xs font-medium text-destructive" role="alert">
                            {{ form.errors.is_shared }}
                        </p>
                    </div>
                </div>
            </section>

            <section v-show="form.is_shared" class="space-y-4">
                <h2 class="text-base font-semibold text-foreground">{{ labels.allocations }}</h2>
                <p v-if="form.errors.allocations" class="text-xs font-medium text-destructive" role="alert">
                    {{ form.errors.allocations }}
                </p>

                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div v-for="(row, index) in form.allocations" :key="row.sector">
                        <FormField
                            :label="sectorOptions.find((option) => option.value === row.sector)?.label ?? row.sector"
                            :for-id="`expense-alloc-percent-${index}`"
                            :error="allocationError(index, 'percent') ?? allocationError(index, 'sector')"
                        >
                            <TextInput
                                :id="`expense-alloc-percent-${index}`"
                                v-model="row.percent"
                                type="number"
                                name="percent"
                                min="0"
                                max="100"
                                step="0.01"
                                inputmode="decimal"
                                :invalid="Boolean(allocationError(index, 'percent') ?? allocationError(index, 'sector'))"
                            />
                        </FormField>
                    </div>
                </div>
            </section>

            <div class="flex flex-wrap items-center gap-2">
                <ShadButton
                    type="submit"
                    class="inline-flex items-center justify-center rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-primary-foreground shadow-sm transition-colors hover:bg-primary/90 disabled:cursor-not-allowed disabled:opacity-60"
                    :disabled="form.processing"
                >
                    {{ labels.save }}
                </ShadButton>
                <Link
                    :href="urls.index"
                    class="rounded-lg border border-border bg-card px-4 py-2 text-sm font-medium text-foreground hover:bg-accent"
                >
                    {{ labels.cancel }}
                </Link>
            </div>
        </form>
    </ShadCard>
</template>
