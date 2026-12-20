<script setup lang="ts">
import ShadButton from '@/components/ui/button/Button.vue';
import ShadCard from '@/components/ui/card/Card.vue';
import { computed } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import PageHeader from '@/components/app/PageHeader.vue';
import FormField from '@/components/app/FormField.vue';
import TextInput from '@/components/app/TextInput.vue';
import TextArea from '@/components/app/TextArea.vue';
import Checkbox from '@/components/app/Checkbox.vue';

interface CustomerRecord {
    id?: number | null;
    name: string;
    phone: string;
    address: string;
    notes: string;
    is_active: boolean;
    credit_limit?: string;
}

const props = defineProps<{
    title: string;
    record: CustomerRecord;
    canSetCreditLimit: boolean;
    urls: { store?: string | null; update?: string | null; index: string };
    labels: {
        form_hint: string;
        name: string;
        phone: string;
        address: string;
        notes: string;
        is_active: string;
        save: string;
        cancel: string;
        back: string;
        credit_limit?: string;
        credit_limit_hint?: string;
    };
}>();

const isEdit = computed(() => typeof props.record.id === 'number');

const form = useForm({
    name: props.record.name,
    phone: props.record.phone,
    address: props.record.address,
    notes: props.record.notes,
    is_active: props.record.is_active,
    credit_limit: props.record.credit_limit ?? '0.00',
});

function submit(): void {
    form.transform((data) => {
        const payload: Record<string, string | boolean> = {
            name: data.name,
            phone: data.phone,
            address: data.address,
            notes: data.notes,
            is_active: data.is_active,
        };

        if (props.canSetCreditLimit) {
            payload.credit_limit = data.credit_limit;
        }

        return payload;
    });

    if (isEdit.value && props.urls.update) {
        form.put(props.urls.update, { preserveScroll: true });
    } else if (props.urls.store) {
        form.post(props.urls.store, { preserveScroll: true });
    }
}
</script>

<template>
    <PageHeader :title="title">
        <template #actions>
            <Link
                :href="urls.index"
                class="rounded-lg border border-border bg-card px-3 py-2 text-sm font-medium text-foreground hover:bg-accent"
            >
                {{ labels.back }}
            </Link>
        </template>
    </PageHeader>

    <p class="-mt-3 mb-4 text-sm text-muted-foreground">{{ labels.form_hint }}</p>

    <ShadCard as="div" class="max-w-3xl rounded-xl border border-border bg-card p-6 shadow-sm block ring-0 gap-0 overflow-visible">
        <form class="space-y-4" novalidate @submit.prevent="submit">
            <div class="grid gap-4 sm:grid-cols-2">
                <FormField :label="labels.name" for-id="customer-name" :error="form.errors.name" required>
                    <TextInput
                        id="customer-name"
                        v-model="form.name"
                        name="name"
                        maxlength="150"
                        required
                        :invalid="Boolean(form.errors.name)"
                    />
                </FormField>

                <FormField :label="labels.phone" for-id="customer-phone" :error="form.errors.phone">
                    <TextInput
                        id="customer-phone"
                        v-model="form.phone"
                        type="tel"
                        name="phone"
                        inputmode="tel"
                        maxlength="30"
                        :invalid="Boolean(form.errors.phone)"
                    />
                </FormField>

                <FormField
                    v-if="canSetCreditLimit"
                    :label="labels.credit_limit ?? ''"
                    for-id="customer-credit-limit"
                    :error="form.errors.credit_limit"
                    :hint="labels.credit_limit_hint"
                >
                    <TextInput
                        id="customer-credit-limit"
                        v-model="form.credit_limit"
                        type="number"
                        name="credit_limit"
                        min="0"
                        step="0.01"
                        inputmode="decimal"
                        :invalid="Boolean(form.errors.credit_limit)"
                    />
                </FormField>

                <div class="space-y-1.5">
                    <Checkbox id="customer-active" v-model="form.is_active" :label="labels.is_active" />
                    <p v-if="form.errors.is_active" class="text-xs font-medium text-destructive" role="alert">
                        {{ form.errors.is_active }}
                    </p>
                </div>

                <div class="sm:col-span-2">
                    <FormField :label="labels.address" for-id="customer-address" :error="form.errors.address">
                        <TextArea
                            id="customer-address"
                            v-model="form.address"
                            name="address"
                            :rows="2"
                            maxlength="2000"
                            :invalid="Boolean(form.errors.address)"
                        />
                    </FormField>
                </div>

                <div class="sm:col-span-2">
                    <FormField :label="labels.notes" for-id="customer-notes" :error="form.errors.notes">
                        <TextArea
                            id="customer-notes"
                            v-model="form.notes"
                            name="notes"
                            :rows="3"
                            maxlength="2000"
                            :invalid="Boolean(form.errors.notes)"
                        />
                    </FormField>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2 pt-2">
                <ShadButton
                    type="submit"
                    class="inline-flex items-center justify-center rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-primary-foreground shadow-sm hover:bg-primary/90 disabled:cursor-not-allowed disabled:opacity-60"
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
