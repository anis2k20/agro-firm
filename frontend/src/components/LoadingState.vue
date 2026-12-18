<script setup lang="ts">
import { useI18n } from '@/composables/useI18n'

const { t } = useI18n()
</script>

<template>
  <div
    class="flex flex-col items-center justify-center gap-3 rounded-xl border border-border bg-card px-4 py-10"
    role="status"
  >
    <span
      aria-hidden="true"
      class="h-8 w-8 animate-spin rounded-full border-2 border-muted border-t-primary"
    ></span>
    <span class="text-sm text-muted-foreground">{{ t('common.loading') }}</span>
  </div>
</template>
