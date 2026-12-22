<script setup lang="ts">
import { ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import AppButton from '@/components/AppButton.vue'
import AppInput from '@/components/AppInput.vue'
import LocaleSwitch from '@/components/LocaleSwitch.vue'
import { useI18n } from '@/composables/useI18n'
import { useNotify } from '@/composables/useNotify'
import { extractApiError } from '@/services/api'
import { useAuthStore } from '@/stores/auth'

const route = useRoute()
const router = useRouter()
const { t } = useI18n()
const notify = useNotify()
const auth = useAuthStore()

const phone = ref('')
const password = ref('')
const errors = ref<Record<string, string>>({})
const formError = ref('')
const processing = ref(false)

function safeRedirect(): string {
  const target = route.query.redirect
  if (
    typeof target === 'string' &&
    target.startsWith('/') &&
    !target.startsWith('//') &&
    !target.includes('\\')
  ) {
    return target
  }
  return '/'
}

async function submit(): Promise<void> {
  if (processing.value) {
    return
  }
  errors.value = {}
  formError.value = ''
  processing.value = true

  try {
    await auth.login(phone.value.trim(), password.value)
    notify.success(t('toast.welcome'))
    await router.replace(safeRedirect())
  } catch (error) {
    const details = extractApiError(error)
    const mapped: Record<string, string> = {}
    for (const [field, messages] of Object.entries(details.errors)) {
      const first = messages[0]
      if (first) {
        mapped[field] = first
      }
    }
    errors.value = mapped
    const firstError = Object.values(mapped)[0]
    if (!firstError) {
      formError.value = details.message || t('auth.invalid')
    }
    notify.error(firstError || formError.value || t('auth.invalid'))
  } finally {
    processing.value = false
  }
}
</script>

<template>
  <div class="min-h-screen bg-background px-4 py-10 text-foreground">
    <div class="mx-auto flex max-w-md flex-col gap-6">
      <div class="flex items-center justify-between gap-3">
        <div>
          <h1 class="text-2xl font-bold text-primary">{{ t('app.portal') }}</h1>
          <p class="text-sm text-muted-foreground">{{ t('auth.subtitle') }}</p>
        </div>
        <LocaleSwitch />
      </div>

      <form
        class="space-y-5 rounded-xl border border-border bg-card p-5 shadow-sm"
        @submit.prevent="submit"
      >
        <div>
          <h2 class="text-lg font-semibold">{{ t('auth.title') }}</h2>
        </div>

        <div
          v-if="formError"
          role="alert"
          class="rounded-lg bg-destructive-soft px-3 py-2 text-sm text-destructive-soft-foreground"
        >
          {{ formError }}
        </div>

        <AppInput
          id="login-phone"
          v-model="phone"
          type="tel"
          inputmode="tel"
          autocomplete="tel"
          :label="t('auth.phone')"
          :placeholder="t('auth.phonePlaceholder')"
          :error="errors.phone || ''"
          required
        />

        <AppInput
          id="login-password"
          v-model="password"
          type="password"
          autocomplete="current-password"
          :label="t('auth.password')"
          :placeholder="t('auth.passwordPlaceholder')"
          :error="errors.password || ''"
          required
        />

        <AppButton type="submit" block :loading="processing" :disabled="processing">
          {{ processing ? t('auth.submitting') : t('auth.submit') }}
        </AppButton>
      </form>
    </div>
  </div>
</template>
