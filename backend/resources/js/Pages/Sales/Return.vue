<script setup lang="ts">
import ShadButton from '@/components/ui/button/Button.vue';
import ShadCard from '@/components/ui/card/Card.vue';
import ShadTable from '@/components/ui/table/Table.vue';
import ShadTableBody from '@/components/ui/table/TableBody.vue';
import ShadTableCell from '@/components/ui/table/TableCell.vue';
import ShadTableHead from '@/components/ui/table/TableHead.vue';
import ShadTableHeader from '@/components/ui/table/TableHeader.vue';
import ShadTableRow from '@/components/ui/table/TableRow.vue';
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/layouts/AdminLayout.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import FormField from '@/components/app/FormField.vue';
import TextInput from '@/components/app/TextInput.vue';
import TextArea from '@/components/app/TextArea.vue';
import Select from '@/components/app/Select.vue';
import Checkbox from '@/components/app/Checkbox.vue';

defineOptions({ layout: AdminLayout });

interface ReturnItem {
    id: number;
    product_name: string;
    base_qty: string;
    base_unit_label: string | null;
    returnable_qty: string;
}

interface ReturnItemInput {
    sale_item_id: number;
    base_qty: string;
    restock: boolean;
}

interface ReturnForm {
    returned_on: string;
    refund_method: string;
    reason: string;
    items: Record<string, ReturnItemInput>;
}

const props = defineProps<{
    title: string;
    sale: {
        id: number;
        invoice_no: string;
        sold_on: string | null;
        customer_name: string | null;
    };
    items: ReturnItem[];
    options: { refund_methods: Record<string, string> };
    today: string;
    urls: { store: string; show: string };
    labels: {
        back: string;
        cancel: string;
        header: string;
        items: string;
        returned_on: string;
        refund_method: string;
        reason: string;
        product: string;
        quantity: string;
        returnable_qty: string;
        return_qty: string;
        restock: string;
        return_record: string;
        walk_in: string;
    };
}>();

const refundMethodOptions = computed(() =>
    Object.entries(props.options.refund_methods).map(([value, label]) => ({ value, label })),
);

function initialItems(): Record<string, ReturnItemInput> {
    const rows: Record<string, ReturnItemInput> = {};

    for (const item of props.items) {
        rows[String(item.id)] = {
            sale_item_id: item.id,
            base_qty: '',
            restock: true,
        };
    }

    return rows;
}

const form = useForm<ReturnForm>({
    returned_on: props.today,
    refund_method: 'cash',
    reason: '',
    items: initialItems(),
});

const errors = computed<Record<string, string | undefined>>(
    () => form.errors as unknown as Record<string, string | undefined>,
);

function itemError(id: number, field: 'base_qty' | 'sale_item_id'): string | undefined {
    return errors.value[`items.${id}.${field}`];
}

function submit(): void {
    form.post(props.urls.store, { preserveScroll: true });
}
</script>

<template>
    <Head :title="title" />
    <PageHeader :title="title">
        <template #actions>
            <Link
                :href="urls.show"
                class="rounded-lg border border-border bg-card px-3 py-1.5 text-sm font-medium text-foreground hover:bg-accent"
            >
                {{ labels.back }}
            </Link>
        </template>
    </PageHeader>

    <p class="-mt-3 mb-4 text-sm text-muted-foreground">
        {{ sale.sold_on ?? '—' }} — {{ sale.customer_name ?? labels.walk_in }}
    </p>

    <form class="space-y-6" novalidate @submit.prevent="submit">
        <ShadCard as="section" class="rounded-xl border border-border bg-card p-5 shadow-sm block ring-0 gap-0 overflow-visible">
            <h2 class="mb-4 text-base font-semibold text-foreground">{{ labels.header }}</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <FormField :label="labels.returned_on" for-id="return-date" :error="form.errors.returned_on" required>
                    <TextInput
                        id="return-date"
                        v-model="form.returned_on"
                        type="date"
                        name="returned_on"
                        :max="today"
                        required
                        :invalid="Boolean(form.errors.returned_on)"
                    />
                </FormField>

                <FormField
                    :label="labels.refund_method"
                    for-id="return-refund-method"
                    :error="form.errors.refund_method"
                    required
                >
                    <Select
                        id="return-refund-method"
                        v-model="form.refund_method"
                        name="refund_method"
                        :options="refundMethodOptions"
                        :invalid="Boolean(form.errors.refund_method)"
                    />
                </FormField>

                <div class="sm:col-span-2">
                    <FormField :label="labels.reason" for-id="return-reason" :error="form.errors.reason" required>
                        <TextArea
                            id="return-reason"
                            v-model="form.reason"
                            name="reason"
                            :rows="2"
                            maxlength="1000"
                            required
                            :invalid="Boolean(form.errors.reason)"
                        />
                    </FormField>
                </div>
            </div>
        </ShadCard>

        <ShadCard as="section" class="rounded-xl border border-border bg-card p-5 shadow-sm block ring-0 gap-0 overflow-visible">
            <h2 class="mb-3 text-base font-semibold text-foreground">{{ labels.items }}</h2>
            <p v-if="form.errors.items" class="mb-2 text-xs font-medium text-destructive" role="alert">
                {{ form.errors.items }}
            </p>

            <div class="overflow-x-auto">
                <ShadTable class="min-w-full divide-y divide-border text-sm">
                    <ShadTableHeader class="bg-muted">
                        <ShadTableRow>
                            <ShadTableHead scope="col" class="px-4 py-3 text-left font-medium text-muted-foreground">
                                {{ labels.product }}
                            </ShadTableHead>
                            <ShadTableHead scope="col" class="px-4 py-3 text-left font-medium text-muted-foreground">
                                {{ labels.quantity }}
                            </ShadTableHead>
                            <ShadTableHead scope="col" class="px-4 py-3 text-left font-medium text-muted-foreground">
                                {{ labels.returnable_qty }}
                            </ShadTableHead>
                            <ShadTableHead scope="col" class="px-4 py-3 text-left font-medium text-muted-foreground">
                                {{ labels.return_qty }}
                            </ShadTableHead>
                            <ShadTableHead scope="col" class="px-4 py-3 text-left font-medium text-muted-foreground">
                                {{ labels.restock }}
                            </ShadTableHead>
                        </ShadTableRow>
                    </ShadTableHeader>
                    <ShadTableBody class="divide-y divide-border">
                        <ShadTableRow v-for="item in items" :key="item.id">
                            <ShadTableCell class="px-4 py-3 text-foreground">{{ item.product_name }}</ShadTableCell>
                            <ShadTableCell class="px-4 py-3 text-foreground">
                                {{ item.base_qty }} {{ item.base_unit_label }}
                            </ShadTableCell>
                            <ShadTableCell class="px-4 py-3 text-foreground">{{ item.returnable_qty }}</ShadTableCell>
                            <ShadTableCell class="px-4 py-3">
                                <label class="sr-only" :for="`return-qty-${item.id}`">{{ labels.return_qty }}</label>
                                <TextInput
                                    :id="`return-qty-${item.id}`"
                                    v-model="form.items[String(item.id)].base_qty"
                                    type="number"
                                    min="0.001"
                                    :max="item.returnable_qty"
                                    step="0.001"
                                    inputmode="decimal"
                                    :invalid="Boolean(itemError(item.id, 'base_qty'))"
                                />
                                <p
                                    v-if="itemError(item.id, 'base_qty')"
                                    class="mt-1 text-xs font-medium text-destructive"
                                    role="alert"
                                >
                                    {{ itemError(item.id, 'base_qty') }}
                                </p>
                            </ShadTableCell>
                            <ShadTableCell class="px-4 py-3">
                                <Checkbox v-model="form.items[String(item.id)].restock" :label="labels.restock" />
                            </ShadTableCell>
                        </ShadTableRow>
                    </ShadTableBody>
                </ShadTable>
            </div>
        </ShadCard>

        <div class="flex flex-wrap items-center gap-2">
            <ShadButton
                type="submit"
                class="inline-flex items-center justify-center rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-primary-foreground shadow-sm transition-colors hover:bg-primary/90 disabled:cursor-not-allowed disabled:opacity-60"
                :disabled="form.processing"
                :aria-busy="form.processing ? 'true' : 'false'"
            >
                {{ labels.return_record }}
            </ShadButton>
            <Link
                :href="urls.show"
                class="rounded-lg border border-border bg-card px-3 py-2 text-sm font-medium text-foreground hover:bg-accent"
            >
                {{ labels.cancel }}
            </Link>
        </div>
    </form>
</template>
