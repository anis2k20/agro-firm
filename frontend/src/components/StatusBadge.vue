<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from '@/composables/useI18n'

const props = defineProps<{ status: string }>()
const { t } = useI18n()

const label = computed(() => {
  const key = `status.${props.status}`
  const translated = t(key)
  return translated === key ? props.status : translated
})

const classes = computed(() => {
  if (props.status === 'completed' || props.status === 'active' || props.status === 'done') {
    return 'bg-success-soft text-success-soft-foreground'
  }
  if (props.status === 'cancelled' || props.status === 'skipped') {
    return 'bg-destructive-soft text-destructive-soft-foreground'
  }
  if (props.status === 'pending') {
    return 'bg-warning-soft text-warning-soft-foreground'
  }
  return 'bg-muted text-muted-foreground'
})
</script>

<template>
  <span
    class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold"
    :class="classes"
  >
    {{ label }}
  </span>
</template>
