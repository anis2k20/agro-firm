<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import AdminLayout from '@/layouts/AdminLayout.vue';
import CustomerForm from './CustomerForm.vue';

defineOptions({ layout: AdminLayout });

defineProps<{
    title: string;
    record: {
        id?: number | null;
        name: string;
        phone: string;
        address: string;
        notes: string;
        is_active: boolean;
        credit_limit?: string;
    };
    canSetCreditLimit: boolean;
    urls: { store?: string | null; update: string; index: string };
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
</script>

<template>
    <Head :title="title" />
    <CustomerForm
        :title="title"
        :record="record"
        :can-set-credit-limit="canSetCreditLimit"
        :urls="urls"
        :labels="labels"
    />
</template>
