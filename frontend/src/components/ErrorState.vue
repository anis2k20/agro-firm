<script setup lang="ts">
import AppButton from './AppButton.vue'
import { useI18n } from '@/composables/useI18n'

withDefaults(
  defineProps<{
    message?: string
  }>(),
  { message: '' },
)

defineEmits<{
  retry: []
}>()

const { t } = useI18n()
</script>

<template>
  <div
    role="alert"
    class="flex flex-col items-start gap-3 rounded-xl border border-destructive-soft bg-destructive-soft px-4 py-5 text-destructive-soft-foreground"
  >
    <p class="text-base font-medium">{{ message || t('common.error') }}</p>
    <AppButton variant="secondary" @click="$emit('retry')">{{ t('common.retry') }}</AppButton>
  </div>
</template>
