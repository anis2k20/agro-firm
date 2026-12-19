<script setup lang="ts">
import AdminLayout from '@/layouts/AdminLayout.vue';
import MasterDataEdit from '@/components/app/MasterDataEdit.vue';
import type { MasterDataEditProps } from '@/types';

defineOptions({ layout: AdminLayout });

const props = defineProps<MasterDataEditProps>();
</script>

<template>
    <MasterDataEdit v-bind="props" />
</template>
