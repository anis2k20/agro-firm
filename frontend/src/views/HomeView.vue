<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import LoadingState from '@/components/LoadingState.vue'
import ErrorState from '@/components/ErrorState.vue'
import { useI18n } from '@/composables/useI18n'
import { useFormat } from '@/composables/useFormat'
import { useNotify } from '@/composables/useNotify'
import { extractApiError } from '@/services/api'
import { useAuthStore } from '@/stores/auth'

const { t } = useI18n()
const { formatMoney } = useFormat()
const notify = useNotify()
const auth = useAuthStore()

const loading = ref(true)
const error = ref('')
const me = computed(() => auth.me)

async function load(): Promise<void> {
  loading.value = true
  error.value = ''
  try {
    await auth.loadMe()
  } catch (caught) {
    const details = extractApiError(caught)
    if (details.status !== 401) {
      error.value = details.message || t('common.error')
      notify.error(error.value)
    }
  } finally {
    loading.value = false
  }
}

onMounted(load)
</script>

<template>
  <section class="space-y-4">
    <header class="space-y-1">
      <h1 class="text-xl font-bold">{{ t('home.title') }}</h1>
      <p v-if="me" class="text-base text-muted-foreground">
        {{ me.name || me.phone }} · {{ me.phone }}
      </p>
    </header>

    <LoadingState v-if="loading" />
    <ErrorState v-else-if="error" :message="error" @retry="load" />

    <template v-else-if="me">
      <div class="grid gap-4 sm:grid-cols-2">
        <div class="rounded-xl border border-border bg-card p-4">
          <p class="text-sm text-muted-foreground">{{ t('home.totalDue') }}</p>
          <p class="mt-1 text-2xl font-bold text-destructive">{{ formatMoney(me.total_due) }}</p>
          <RouterLink
            :to="{ name: 'purchases' }"
            class="mt-3 inline-flex min-h-11 items-center text-sm font-medium text-primary"
          >
            {{ t('home.viewPurchases') }}
          </RouterLink>
        </div>

        <div class="rounded-xl border border-border bg-card p-4">
          <p class="text-sm text-muted-foreground">{{ t('home.voucherBalance') }}</p>
          <p class="mt-1 text-2xl font-bold text-success">
            {{ formatMoney(me.voucher_balance) }}
          </p>
          <RouterLink
            :to="{ name: 'vouchers' }"
            class="mt-3 inline-flex min-h-11 items-center text-sm font-medium text-primary"
          >
            {{ t('home.viewVouchers') }}
          </RouterLink>
        </div>
      </div>

      <div class="flex flex-wrap gap-2">
        <RouterLink
          :to="{ name: 'stock' }"
          class="inline-flex min-h-11 items-center rounded-lg border border-border bg-secondary px-4 text-sm font-medium text-secondary-foreground"
        >
          {{ t('home.viewStock') }}
        </RouterLink>
        <RouterLink
          :to="{ name: 'purchases' }"
          class="inline-flex min-h-11 items-center rounded-lg border border-border px-4 text-sm font-medium text-foreground"
        >
          {{ t('home.viewPurchases') }}
        </RouterLink>
      </div>
    </template>
  </section>
</template>
