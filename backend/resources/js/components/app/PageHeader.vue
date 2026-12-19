<script setup lang="ts">
defineProps<{
    title: string;
}>();
</script>

<template>
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold tracking-tight text-foreground">{{ title }}</h1>
        <div class="flex flex-wrap items-center gap-2">
            <slot name="actions" />
        </div>
    </div>
</template>
