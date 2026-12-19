<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import AdminLayout from '@/layouts/AdminLayout.vue';
import UserForm from './UserForm.vue';

defineOptions({ layout: AdminLayout });

defineProps<{
    title: string;
    roles: { value: string; label: string }[];
    record: { id: number; name: string; email: string; role: string | null; locale: string; is_active: boolean };
    urls: { update: string; index: string };
    labels: Record<string, string>;
}>();
</script>

<template>
    <Head :title="title" />
    <UserForm
        :title="title"
        :roles="roles"
        :record="record"
        :urls="urls"
        :labels="labels"
    />
</template>
