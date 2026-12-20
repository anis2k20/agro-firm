<script setup lang="ts">
import ShadButton from '@/components/ui/button/Button.vue';
import ShadCard from '@/components/ui/card/Card.vue';
import { Head, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/layouts/AdminLayout.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import FormField from '@/components/app/FormField.vue';
import TextInput from '@/components/app/TextInput.vue';
import TextArea from '@/components/app/TextArea.vue';

defineOptions({ layout: AdminLayout });

const props = defineProps<{
    title: string;
    values: {
        farm_name: string;
        address: string;
        phone: string;
        receipt_footer: string;
        voucher_default_days: string;
        vaccine_reminder_days: string;
    };
    urls: { update: string };
    labels: {
        title: string;
        farm_name: string;
        address: string;
        phone: string;
        receipt_footer: string;
        voucher_default_days: string;
        vaccine_reminder_days: string;
        save: string;
    };
}>();

const form = useForm({
    farm_name: props.values.farm_name,
    address: props.values.address,
    phone: props.values.phone,
    receipt_footer: props.values.receipt_footer,
    voucher_default_days: props.values.voucher_default_days,
    vaccine_reminder_days: props.values.vaccine_reminder_days,
});

function submit(): void {
    form.put(props.urls.update, { preserveScroll: true });
}
</script>

<template>
    <Head :title="title" />
    <PageHeader :title="labels.title" />

    <ShadCard as="div" class="max-w-2xl rounded-xl border border-border bg-card p-6 shadow-sm block ring-0 gap-0 overflow-visible">
        <form class="space-y-4" novalidate @submit.prevent="submit">
            <FormField :label="labels.farm_name" for-id="farm_name" :error="form.errors.farm_name" required>
                <TextInput
                    id="farm_name"
                    v-model="form.farm_name"
                    name="farm_name"
                    maxlength="150"
                    :invalid="Boolean(form.errors.farm_name)"
                />
            </FormField>

            <FormField :label="labels.address" for-id="address" :error="form.errors.address">
                <TextArea
                    id="address"
                    v-model="form.address"
                    name="address"
                    :rows="3"
                    maxlength="500"
                    :invalid="Boolean(form.errors.address)"
                />
            </FormField>

            <FormField :label="labels.phone" for-id="phone" :error="form.errors.phone">
                <TextInput
                    id="phone"
                    v-model="form.phone"
                    name="phone"
                    maxlength="30"
                    :invalid="Boolean(form.errors.phone)"
                />
            </FormField>

            <FormField :label="labels.receipt_footer" for-id="receipt_footer" :error="form.errors.receipt_footer">
                <TextInput
                    id="receipt_footer"
                    v-model="form.receipt_footer"
                    name="receipt_footer"
                    maxlength="255"
                    :invalid="Boolean(form.errors.receipt_footer)"
                />
            </FormField>

            <FormField
                :label="labels.voucher_default_days"
                for-id="voucher_default_days"
                :error="form.errors.voucher_default_days"
                required
            >
                <TextInput
                    id="voucher_default_days"
                    v-model="form.voucher_default_days"
                    name="voucher_default_days"
                    type="number"
                    min="1"
                    max="365"
                    :invalid="Boolean(form.errors.voucher_default_days)"
                />
            </FormField>

            <FormField
                :label="labels.vaccine_reminder_days"
                for-id="vaccine_reminder_days"
                :error="form.errors.vaccine_reminder_days"
                required
            >
                <TextInput
                    id="vaccine_reminder_days"
                    v-model="form.vaccine_reminder_days"
                    name="vaccine_reminder_days"
                    type="number"
                    min="0"
                    max="365"
                    :invalid="Boolean(form.errors.vaccine_reminder_days)"
                />
            </FormField>

            <div class="flex flex-wrap items-center gap-2 pt-2">
                <ShadButton
                    type="submit"
                    class="inline-flex items-center justify-center rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-primary-foreground shadow-sm hover:bg-primary/90 disabled:cursor-not-allowed disabled:opacity-60"
                    :disabled="form.processing"
                    :aria-busy="form.processing ? 'true' : 'false'"
                >
                    {{ labels.save }}
                </ShadButton>
            </div>
        </form>
    </ShadCard>
</template>
