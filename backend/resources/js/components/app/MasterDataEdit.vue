<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import PageHeader from '@/components/app/PageHeader.vue';
import MasterDataField from '@/components/app/MasterDataField.vue';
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
            <Link
                :href="urls.index"
                class="rounded-lg border border-border bg-card px-3 py-1.5 text-sm font-medium text-foreground hover:bg-accent"
            >
                {{ labels.back }}
            </Link>
        </template>
    </PageHeader>

    <div class="max-w-2xl rounded-xl border border-border bg-card p-6 shadow-sm">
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
                <button
                    type="submit"
                    class="inline-flex items-center justify-center rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-primary-foreground shadow-sm transition-colors hover:bg-primary/90 focus:outline-none focus:ring-2 focus:ring-ring focus:ring-offset-2 focus:ring-offset-background disabled:cursor-not-allowed disabled:opacity-60"
                    :disabled="form.processing"
                    :aria-busy="form.processing ? 'true' : 'false'"
                >
                    {{ labels.save }}
                </button>
                <Link
                    :href="urls.index"
                    class="rounded-lg border border-border bg-card px-3 py-2 text-sm font-medium text-foreground hover:bg-accent"
                >
                    {{ labels.cancel }}
                </Link>
            </div>
        </form>
    </div>
</template>
