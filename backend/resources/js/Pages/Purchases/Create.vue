<script setup lang="ts">
import ShadButton from '@/components/ui/button/Button.vue';
import ShadCard from '@/components/ui/card/Card.vue';
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/layouts/AdminLayout.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import FormField from '@/components/app/FormField.vue';
import TextInput from '@/components/app/TextInput.vue';
import TextArea from '@/components/app/TextArea.vue';
import Select from '@/components/app/Select.vue';

defineOptions({ layout: AdminLayout });

interface PurchaseItemForm {
    item_id: string;
    quantity: string;
    unit_price: string;
}

interface PurchaseForm {
    supplier_id: string;
    purchased_on: string;
    paid_amount: string;
    notes: string;
    items: PurchaseItemForm[];
}

const props = defineProps<{
    title: string;
    hint: string;
    options: {
        suppliers: Record<string, string>;
        items: Record<string, string>;
    };
    today: string;
    defaults: { purchased_on: string; paid_amount: string };
    urls: { store: string; index: string };
    labels: Record<string, string>;
}>();

const form = useForm<PurchaseForm>({
    supplier_id: '',
    purchased_on: props.defaults.purchased_on,
    paid_amount: props.defaults.paid_amount,
    notes: '',
    items: [
        {
            item_id: '',
            quantity: '',
            unit_price: '',
        },
    ],
});

const errors = computed<Record<string, string | undefined>>(
    () => form.errors as unknown as Record<string, string | undefined>,
);

function errorFor(key: string): string | undefined {
    return errors.value[key];
}

const supplierOptions = computed(() =>
    Object.entries(props.options.suppliers).map(([value, label]) => ({ value, label })),
);
const itemOptions = computed(() =>
    Object.entries(props.options.items).map(([value, label]) => ({ value, label })),
);

function addItem(): void {
    form.items.push({ item_id: '', quantity: '', unit_price: '' });
}

function removeItem(index: number): void {
    form.items.splice(index, 1);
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
                :href="urls.index"
                class="rounded-lg border border-border bg-card px-3 py-1.5 text-sm font-medium text-foreground hover:bg-accent"
            >
                {{ labels.back }}
            </Link>
        </template>
    </PageHeader>

    <p class="-mt-3 mb-4 text-sm text-muted-foreground">{{ hint }}</p>

    <ShadCard as="div" class="max-w-5xl rounded-xl border border-border bg-card p-6 shadow-sm block ring-0 gap-0 overflow-visible">
        <form class="space-y-6" novalidate @submit.prevent="submit">
            <section class="space-y-4">
                <h2 class="text-base font-semibold text-foreground">{{ labels.summary }}</h2>

                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <FormField :label="labels.supplier" for-id="supplier_id" :error="form.errors.supplier_id" required>
                        <Select
                            id="supplier_id"
                            v-model="form.supplier_id"
                            name="supplier_id"
                            :options="supplierOptions"
                            :placeholder="labels.none"
                            :invalid="Boolean(form.errors.supplier_id)"
                        />
                    </FormField>

                    <FormField
                        :label="labels.purchased_on"
                        for-id="purchased_on"
                        :error="form.errors.purchased_on"
                        required
                    >
                        <TextInput
                            id="purchased_on"
                            v-model="form.purchased_on"
                            type="date"
                            name="purchased_on"
                            :max="today"
                            required
                            :invalid="Boolean(form.errors.purchased_on)"
                        />
                    </FormField>

                    <FormField
                        :label="labels.paid_amount"
                        for-id="paid_amount"
                        :error="form.errors.paid_amount"
                        required
                    >
                        <TextInput
                            id="paid_amount"
                            v-model="form.paid_amount"
                            type="number"
                            name="paid_amount"
                            min="0"
                            step="0.01"
                            inputmode="decimal"
                            required
                            :invalid="Boolean(form.errors.paid_amount)"
                        />
                    </FormField>

                    <div class="sm:col-span-2 lg:col-span-3">
                        <FormField :label="labels.notes" for-id="notes" :error="form.errors.notes">
                            <TextArea
                                id="notes"
                                v-model="form.notes"
                                name="notes"
                                :rows="3"
                                maxlength="2000"
                                :invalid="Boolean(form.errors.notes)"
                            />
                        </FormField>
                    </div>
                </div>
            </section>

            <section class="space-y-4">
                <h2 class="text-base font-semibold text-foreground">{{ labels.items }}</h2>

                <p v-if="errorFor('items')" class="text-xs font-medium text-destructive" role="alert">
                    {{ errorFor('items') }}
                </p>

                <div
                    v-for="(row, index) in form.items"
                    :key="index"
                    class="grid gap-3 rounded-lg border border-border bg-muted/40 p-3 sm:grid-cols-2 lg:grid-cols-4"
                >
                    <FormField
                        :label="`${labels.item} #${index + 1}`"
                        :for-id="`purchase-item-${index}`"
                        :error="errorFor(`items.${index}.item_id`)"
                        required
                    >
                        <Select
                            :id="`purchase-item-${index}`"
                            v-model="row.item_id"
                            :options="itemOptions"
                            :placeholder="labels.none"
                            :invalid="Boolean(errorFor(`items.${index}.item_id`))"
                        />
                    </FormField>

                    <FormField
                        :label="labels.quantity"
                        :for-id="`purchase-quantity-${index}`"
                        :error="errorFor(`items.${index}.quantity`)"
                        required
                    >
                        <TextInput
                            :id="`purchase-quantity-${index}`"
                            v-model="row.quantity"
                            type="number"
                            min="0.001"
                            step="0.001"
                            inputmode="decimal"
                            required
                            :invalid="Boolean(errorFor(`items.${index}.quantity`))"
                        />
                    </FormField>

                    <FormField
                        :label="labels.unit_price"
                        :for-id="`purchase-unit-price-${index}`"
                        :error="errorFor(`items.${index}.unit_price`)"
                        required
                    >
                        <TextInput
                            :id="`purchase-unit-price-${index}`"
                            v-model="row.unit_price"
                            type="number"
                            min="0"
                            step="0.0001"
                            inputmode="decimal"
                            required
                            :invalid="Boolean(errorFor(`items.${index}.unit_price`))"
                        />
                    </FormField>

                    <div class="flex items-end">
                        <ShadButton
                            type="button"
                            class="rounded-lg border border-border bg-card px-3 py-2 text-sm font-medium text-foreground hover:bg-accent"
                            @click="removeItem(index)"
                        >
                            {{ labels.delete }}
                        </ShadButton>
                    </div>
                </div>

                <div>
                    <ShadButton
                        type="button"
                        class="rounded-lg border border-border bg-card px-3 py-2 text-sm font-medium text-foreground hover:bg-accent"
                        @click="addItem"
                    >
                        {{ labels.add_item }}
                    </ShadButton>
                </div>
            </section>

            <div class="flex flex-wrap items-center gap-2 pt-2">
                <ShadButton
                    type="submit"
                    class="inline-flex items-center justify-center rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-primary-foreground shadow-sm transition-colors hover:bg-primary/90 disabled:cursor-not-allowed disabled:opacity-60"
                    :disabled="form.processing"
                    :aria-busy="form.processing ? 'true' : 'false'"
                >
                    {{ labels.save }}
                </ShadButton>
                <Link
                    :href="urls.index"
                    class="rounded-lg border border-border bg-card px-3 py-2 text-sm font-medium text-foreground hover:bg-accent"
                >
                    {{ labels.cancel }}
                </Link>
            </div>
        </form>
    </ShadCard>
</template>
