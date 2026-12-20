<script setup lang="ts">
import ShadButton from '@/components/ui/button/Button.vue';
import ShadCard from '@/components/ui/card/Card.vue';
import { computed } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import PageHeader from '@/components/app/PageHeader.vue';
import FormField from '@/components/app/FormField.vue';
import TextInput from '@/components/app/TextInput.vue';
import Select from '@/components/app/Select.vue';
import Checkbox from '@/components/app/Checkbox.vue';

interface UserRecord {
    id?: number;
    name: string;
    email: string;
    role: string | null;
    locale: string;
    is_active: boolean;
}

const props = defineProps<{
    title: string;
    roles: { value: string; label: string }[];
    record: UserRecord;
    urls: { store?: string; update?: string; index: string };
    labels: Record<string, string>;
}>();

const isEdit = computed(() => typeof props.record.id === 'number');

const form = useForm({
    name: props.record.name,
    email: props.record.email,
    password: '',
    password_confirmation: '',
    role: props.record.role ?? '',
    locale: props.record.locale || 'bn',
    is_active: Boolean(props.record.is_active),
});

const localeOptions = computed(() => [
    { value: 'bn', label: props.labels.bangla },
    { value: 'en', label: props.labels.english },
]);

function submit(): void {
    if (isEdit.value && props.urls.update) {
        form.put(props.urls.update, {
            preserveScroll: true,
            onSuccess: () => form.reset('password', 'password_confirmation'),
        });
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

    <ShadCard as="div" class="max-w-2xl rounded-xl border border-border bg-card p-6 shadow-sm block ring-0 gap-0 overflow-visible">
        <form class="space-y-4" novalidate @submit.prevent="submit">
            <FormField :label="labels.name" for-id="name" :error="form.errors.name" required>
                <TextInput id="name" v-model="form.name" name="name" :invalid="Boolean(form.errors.name)" />
            </FormField>

            <FormField :label="labels.email" for-id="email" :error="form.errors.email" required>
                <TextInput id="email" v-model="form.email" type="email" name="email" :invalid="Boolean(form.errors.email)" />
            </FormField>

            <FormField
                :label="labels.password"
                for-id="password"
                :error="form.errors.password"
                :hint="isEdit ? labels.password_hint : null"
                :required="!isEdit"
            >
                <TextInput
                    id="password"
                    v-model="form.password"
                    type="password"
                    name="password"
                    autocomplete="new-password"
                    :invalid="Boolean(form.errors.password)"
                />
            </FormField>

            <FormField
                :label="labels.password_confirmation"
                for-id="password_confirmation"
                :error="form.errors.password_confirmation"
            >
                <TextInput
                    id="password_confirmation"
                    v-model="form.password_confirmation"
                    type="password"
                    name="password_confirmation"
                    autocomplete="new-password"
                />
            </FormField>

            <FormField :label="labels.role" for-id="role" :error="form.errors.role" required>
                <Select
                    id="role"
                    v-model="form.role"
                    :options="roles"
                    :invalid="Boolean(form.errors.role)"
                />
            </FormField>

            <FormField :label="labels.locale" for-id="locale" :error="form.errors.locale" required>
                <Select
                    id="locale"
                    v-model="form.locale"
                    :options="localeOptions"
                    :invalid="Boolean(form.errors.locale)"
                />
            </FormField>

            <div class="space-y-1.5">
                <Checkbox id="is_active" v-model="form.is_active" :label="labels.is_active" />
                <p v-if="form.errors.is_active" class="text-xs font-medium text-destructive" role="alert">
                    {{ form.errors.is_active }}
                </p>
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
