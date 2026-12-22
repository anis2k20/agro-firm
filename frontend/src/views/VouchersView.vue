<script setup lang="ts">
import { onMounted, ref } from 'vue'
import EmptyState from '@/components/EmptyState.vue'
import ErrorState from '@/components/ErrorState.vue'
import LoadingState from '@/components/LoadingState.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import { useFormat } from '@/composables/useFormat'
import { useI18n } from '@/composables/useI18n'
import { useNotify } from '@/composables/useNotify'
import { extractApiError } from '@/services/api'
import { listVouchers } from '@/services/voucherService'
import type { Voucher } from '@/types/portal'

const { t } = useI18n()
const { formatDate, formatMoney } = useFormat()
const notify = useNotify()

const vouchers = ref<Voucher[]>([])
const loading = ref(true)
const error = ref('')

async function load(): Promise<void> {
  loading.value = true
  error.value = ''
  try {
    vouchers.value = await listVouchers()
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
    <header>
      <h1 class="text-xl font-bold">{{ t('vouchers.title') }}</h1>
    </header>

    <LoadingState v-if="loading" />
    <ErrorState v-else-if="error" :message="error" @retry="load" />
    <EmptyState
      v-else-if="vouchers.length === 0"
      :title="t('vouchers.empty')"
      :description="t('vouchers.emptyHint')"
    />

    <ul v-else class="space-y-3">
      <li
        v-for="voucher in vouchers"
        :key="voucher.code"
        class="rounded-xl border border-border bg-card p-4 shadow-sm"
      >
        <div class="flex flex-wrap items-start justify-between gap-2">
          <div>
            <p class="text-sm text-muted-foreground">{{ t('vouchers.code') }}</p>
            <p class="font-mono text-lg font-bold tracking-wide">{{ voucher.code }}</p>
          </div>
          <StatusBadge :status="voucher.status" />
        </div>

        <dl class="mt-3 grid grid-cols-3 gap-2 text-sm">
          <div>
            <dt class="text-muted-foreground">{{ t('vouchers.amount') }}</dt>
            <dd class="font-semibold">{{ formatMoney(voucher.amount) }}</dd>
          </div>
          <div>
            <dt class="text-muted-foreground">{{ t('vouchers.balance') }}</dt>
            <dd class="font-semibold text-success">{{ formatMoney(voucher.balance) }}</dd>
          </div>
          <div>
            <dt class="text-muted-foreground">{{ t('vouchers.expiresOn') }}</dt>
            <dd>{{ formatDate(voucher.expires_on) }}</dd>
          </div>
        </dl>
      </li>
    </ul>
  </section>
</template>
