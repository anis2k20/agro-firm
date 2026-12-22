<script setup lang="ts">
import ShadButton from '@/components/ui/button/Button.vue';
import { Head, useForm } from '@inertiajs/vue3';
import GuestLayout from '@/layouts/GuestLayout.vue';
import FormField from '@/components/app/FormField.vue';
import TextInput from '@/components/app/TextInput.vue';
import Checkbox from '@/components/app/Checkbox.vue';
import { useNotify } from '@/composables/useNotify';

defineOptions({ layout: GuestLayout });

const props = defineProps<{
    labels: {
        title: string;
        subtitle: string;
        email: string;
        password: string;
        remember: string;
        submit: string;
        submitting: string;
        signed_in: string;
    };
}>();

const notify = useNotify();

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

function submit(): void {
    form.post('/login', {
        preserveState: true,
        preserveScroll: true,
        onSuccess: () => notify.success(props.labels.signed_in),
        onFinish: () => form.reset('password'),
    });
}
</script>

<template>
    <Head :title="labels.title" />

    <div class="mb-6">
        <h2 class="text-lg font-semibold text-foreground">{{ labels.title }}</h2>
        <p class="mt-1 text-sm text-muted-foreground">{{ labels.subtitle }}</p>
    </div>

    <form class="space-y-4" novalidate @submit.prevent="submit">
        <FormField :label="labels.email" for-id="email" :error="form.errors.email" required>
            <TextInput
                id="email"
                v-model="form.email"
                type="email"
                name="email"
                autocomplete="username"
                autofocus
                required
                :invalid="Boolean(form.errors.email)"
            />
        </FormField>

        <FormField :label="labels.password" for-id="password" :error="form.errors.password" required>
            <TextInput
                id="password"
                v-model="form.password"
                type="password"
                name="password"
                autocomplete="current-password"
                required
                :invalid="Boolean(form.errors.password)"
            />
        </FormField>

        <Checkbox id="remember" v-model="form.remember" :label="labels.remember" />

        <ShadButton
            type="submit"
            class="inline-flex w-full items-center justify-center rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-primary-foreground shadow-sm transition-colors hover:bg-primary/90 focus:outline-none focus:ring-2 focus:ring-ring focus:ring-offset-2 focus:ring-offset-background disabled:cursor-not-allowed disabled:opacity-60"
            :disabled="form.processing"
            :aria-busy="form.processing ? 'true' : 'false'"
        >
            {{ form.processing ? labels.submitting : labels.submit }}
        </ShadButton>
    </form>
</template>
