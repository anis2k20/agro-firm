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
    class="inline-flex items-center gap-1 rounded-lg border border-border bg-muted p-1"
  >
    <AppButton
      v-for="option in options"
      :key="option.value"
      variant="ghost"
      class="px-2 text-sm"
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
