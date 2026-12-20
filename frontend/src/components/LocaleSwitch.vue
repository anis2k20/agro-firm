<script setup lang="ts">
import AppButton from './AppButton.vue'
import { useI18n, type Locale } from '@/composables/useI18n'

const { locale, setLocale, t } = useI18n()

const options: { value: Locale; label: string }[] = [
  { value: 'bn', label: 'locale.bn' },
  { value: 'en', label: 'locale.en' },
]
</script>

<template>
  <div
    role="group"
    :aria-label="t('locale.label')"
    class="inline-flex items-center gap-0.5 rounded-lg border border-border bg-muted p-0.5"
  >
    <AppButton
      v-for="option in options"
      :key="option.value"
      variant="ghost"
      class="locale-option px-1.5 text-xs"
      :class="
        locale === option.value ? 'bg-card text-foreground shadow-sm' : 'text-muted-foreground'
      "
      :aria-pressed="locale === option.value"
      @click="setLocale(option.value)"
    >
      {{ t(option.label) }}
    </AppButton>
  </div>
</template>

<style scoped>
:deep(.locale-option) {
  min-height: 2rem;
  padding-inline: 0.375rem;
  font-size: 0.75rem;
}
</style>
