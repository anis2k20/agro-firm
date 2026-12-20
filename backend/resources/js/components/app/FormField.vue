<script setup lang="ts">
import Label from '@/components/ui/label/Label.vue';

defineProps<{
    label: string;
    forId?: string;
    error?: string | null;
    hint?: string | null;
    required?: boolean;
}>();
</script>

<template>
    <div class="space-y-1.5">
        <Label :for="forId" class="block text-sm font-medium text-foreground">
            {{ label }}
            <span v-if="required" class="text-destructive" aria-hidden="true">*</span>
        </Label>
        <slot />
        <p v-if="hint && !error" class="text-xs text-muted-foreground">{{ hint }}</p>
        <p v-if="error" class="text-xs font-medium text-destructive" role="alert">{{ error }}</p>
    </div>
</template>
