<script setup lang="ts">
import AdminLayout from '@/layouts/AdminLayout.vue';
import MasterDataIndex from '@/components/app/MasterDataIndex.vue';
import type { MasterDataIndexProps } from '@/types';

defineOptions({ layout: AdminLayout });

const props = defineProps<MasterDataIndexProps>();
</script>

<template>
    <MasterDataIndex v-bind="props" />
</template>
