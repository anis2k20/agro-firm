<script setup lang="ts">
import ShadButton from '@/components/ui/button/Button.vue';
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/layouts/AdminLayout.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import FormField from '@/components/app/FormField.vue';
import TextInput from '@/components/app/TextInput.vue';
import TextArea from '@/components/app/TextArea.vue';
import Select from '@/components/app/Select.vue';

defineOptions({ layout: AdminLayout });

interface VoucherForm {
    customer_id: string;
    amount: string;
    issued_on: string;
    expires_on: string;
    notes: string;
}

const props = defineProps<{
    title: string;
    hint: string;
    today: string;
    defaults: {
        customer_id: number | null;
        issued_on: string;
        expires_on: string;
    };
    options: { customers: Record<string, string>
 };
    urls: { store: string; index: string };
    labels: Record<string, string>;
}>();

const customerOptions = computed(() =>
    Object.entries(props.options.customers).map(([value, label]) => ({ value, label })),
);

const form = useForm<VoucherForm>({
    customer_id: props.defaults.customer_id === null ? '' : String(props.defaults.customer_id),
    amount: '',
    issued_on: props.defaults.issued_on,
    expires_on: props.defaults.expires_on,
    notes: '',
});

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

    <form class="rounded-xl border border-border bg-card p-5 shadow-sm" novalidate @submit.prevent="submit">
        <div class="grid gap-4 sm:grid-cols-2">
            <FormField :label="labels.customer" for-id="voucher-customer" :error="form.errors.customer_id" required>
                <Select
                    id="voucher-customer"
                    v-model="form.customer_id"
                    name="customer_id"
                    :options="customerOptions"
                    :placeholder="labels.none"
                    :invalid="Boolean(form.errors.customer_id)"
                />
            </FormField>

            <FormField :label="labels.amount" for-id="voucher-amount" :error="form.errors.amount" required>
                <TextInput
                    id="voucher-amount"
                    v-model="form.amount"
                    type="number"
                    name="amount"
                    min="0.01"
                    step="0.01"
                    inputmode="decimal"
                    required
                    :invalid="Boolean(form.errors.amount)"
                />
            </FormField>

            <FormField :label="labels.issued_on" for-id="voucher-issued-on" :error="form.errors.issued_on" required>
                <TextInput
                    id="voucher-issued-on"
                    v-model="form.issued_on"
                    type="date"
                    name="issued_on"
                    :max="today"
                    required
                    :invalid="Boolean(form.errors.issued_on)"
                />
            </FormField>

            <FormField
                :label="labels.expires_on"
                for-id="voucher-expires-on"
                :error="form.errors.expires_on"
                :hint="labels.expires_on_hint"
            >
                <TextInput
                    id="voucher-expires-on"
                    v-model="form.expires_on"
                    type="date"
                    name="expires_on"
                    :min="form.issued_on"
                    :invalid="Boolean(form.errors.expires_on)"
                />
            </FormField>

            <div class="sm:col-span-2">
                <FormField :label="labels.notes" for-id="voucher-notes" :error="form.errors.notes">
                    <TextArea
                        id="voucher-notes"
                        v-model="form.notes"
                        name="notes"
                        :rows="2"
                        maxlength="2000"
                        :invalid="Boolean(form.errors.notes)"
                    />
                </FormField>
            </div>
        </div>

        <div class="mt-5 flex flex-wrap items-center gap-2">
            <ShadButton
                type="submit"
                class="inline-flex items-center justify-center rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-primary-foreground shadow-sm transition-colors hover:bg-primary/90 disabled:cursor-not-allowed disabled:opacity-60"
                :disabled="form.processing"
                :aria-busy="form.processing ? 'true' : 'false'"
            >
                {{ labels.submit }}
            </ShadButton>
            <Link
                :href="urls.index"
                class="rounded-lg border border-border bg-card px-3 py-2 text-sm font-medium text-foreground hover:bg-accent"
            >
                {{ labels.cancel }}
            </Link>
        </div>
    </form>
</template>
