<script setup lang="ts">
import { computed } from 'vue'

const props = withDefaults(
  defineProps<{
    type?: 'button' | 'submit'
    variant?: 'primary' | 'secondary' | 'danger' | 'ghost'
    loading?: boolean
    disabled?: boolean
    block?: boolean
  }>(),
  {
    type: 'button',
    variant: 'primary',
    loading: false,
    disabled: false,
    block: false,
  },
)

const variantClasses = computed(() => {
  switch (props.variant) {
    case 'secondary':
      return 'border border-border bg-secondary text-secondary-foreground hover:bg-accent'
    case 'danger':
      return 'bg-destructive text-destructive-foreground hover:opacity-90'
    case 'ghost':
      return 'text-foreground hover:bg-muted'
    default:
      return 'bg-primary text-primary-foreground hover:opacity-90'
  }
})
</script>

<template>
  <button
    :type="type"
    :disabled="disabled || loading"
    :aria-busy="loading"
    class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg px-4 text-base font-medium transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring disabled:cursor-not-allowed disabled:opacity-60"
    :class="[variantClasses, block ? 'w-full' : '']"
  >
    <span
      v-if="loading"
      aria-hidden="true"
      class="h-4 w-4 animate-spin rounded-full border-2 border-current border-t-transparent"
    ></span>
    <slot />
  </button>
</template>
