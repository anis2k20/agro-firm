<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import PageHeader from '@/components/app/PageHeader.vue';
import MasterDataField from '@/components/app/MasterDataField.vue';
import Button from '@/components/ui/button/Button.vue';
import Card from '@/components/ui/card/Card.vue';
import type {
    MasterDataEditProps,
    MasterDataField as MasterDataFieldDef,
    MasterDataFormData,
} from '@/types';

const props = defineProps<MasterDataEditProps>();

const isEdit = computed(() => typeof props.urls.update === 'string');

function initialValues(): MasterDataFormData {
    const values: MasterDataFormData = {};

    for (const field of props.fields) {
        const current = props.record[field.name];
        const fallback = field.type === 'checkbox' ? (field.default ?? false) : (field.default ?? '');

        if (field.type === 'checkbox') {
            values[field.name] = Boolean(current ?? fallback);
        } else if (current === null || current === undefined) {
            if (field.type === 'select' && field.required && (field.default === null || field.default === undefined)) {
                const firstOption = Object.keys(field.options ?? {})[0];
                values[field.name] = firstOption ?? '';
            } else {
                values[field.name] = fallback === null || typeof fallback === 'boolean' ? '' : fallback;
            }
        } else {
            values[field.name] = current;
        }
    }

    return values;
}

const form = useForm<MasterDataFormData>(initialValues());

function submit(): void {
    if (isEdit.value && props.urls.update) {
        form.put(props.urls.update, {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => form.defaults(),
        });

        return;
    }

    if (props.urls.store) {
        form.post(props.urls.store, {
            preserveScroll: true,
        });
    }
}

function fieldError(field: MasterDataFieldDef): string | undefined {
    return form.errors[field.name];
}
</script>

<template>
    <Head :title="title" />
    <PageHeader :title="title">
        <template #actions>
            <Button as-child variant="outline" size="sm">
                <Link :href="urls.index">{{ labels.back }}</Link>
            </Button>
        </template>
    </PageHeader>

    <Card class="max-w-2xl rounded-xl border border-border bg-card p-6 shadow-sm ring-0">
        <form class="space-y-4" novalidate @submit.prevent="submit">
            <MasterDataField
                v-for="field in fields"
                :key="field.name"
                v-model="form[field.name]"
                :field="field"
                :error="fieldError(field)"
                :errors="form.errors"
                :none-label="labels.none"
            />

            <div class="flex flex-wrap items-center gap-2 pt-2">
                <Button
                    type="submit"
                    size="lg"
                    :disabled="form.processing"
                    :aria-busy="form.processing ? 'true' : 'false'"
                >
                    {{ labels.save }}
                </Button>
                <Button as-child variant="outline">
                    <Link :href="urls.index">{{ labels.cancel }}</Link>
                </Button>
            </div>
        </form>
    </Card>
</template>
