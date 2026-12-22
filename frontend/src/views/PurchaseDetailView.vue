<script setup lang="ts">
import { ref, watch } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import AppButton from '@/components/AppButton.vue'
import EmptyState from '@/components/EmptyState.vue'
import ErrorState from '@/components/ErrorState.vue'
import LoadingState from '@/components/LoadingState.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import { useFormat } from '@/composables/useFormat'
import { useI18n } from '@/composables/useI18n'
import { useNotify } from '@/composables/useNotify'
import { extractApiError } from '@/services/api'
import { getPurchase, getPurchaseReceipt } from '@/services/purchaseService'
import type { PurchaseDetail } from '@/types/portal'

const route = useRoute()
const { t } = useI18n()
const { formatDate, formatMoney, formatQuantity } = useFormat()
const notify = useNotify()

const purchase = ref<PurchaseDetail | null>(null)
const loading = ref(true)
const error = ref('')
const receiptLoading = ref(false)
const receiptError = ref('')

function unitLabel(unit: string): string {
  const key = `units.${unit}`
  const translated = t(key)
  return translated === key ? unit : translated
}

function methodLabel(method: string): string {
  const key = `paymentMethods.${method}`
  const translated = t(key)
  return translated === key ? method : translated
}

async function load(): Promise<void> {
  const id = Number(route.params.id)
  if (!Number.isInteger(id) || id <= 0) {
    loading.value = false
    purchase.value = null
    error.value = t('purchases.notFound')
    notify.error(error.value)
    return
  }

  loading.value = true
  error.value = ''
  receiptError.value = ''

  try {
    purchase.value = await getPurchase(id)
  } catch (caught) {
    purchase.value = null
    const details = extractApiError(caught)
    if (details.status !== 401) {
      error.value =
        details.status === 404 ? t('purchases.notFound') : details.message || t('common.error')
      notify.error(error.value)
    }
  } finally {
    loading.value = false
  }
}

async function openReceipt(): Promise<void> {
  if (!purchase.value || receiptLoading.value) {
    return
  }
  receiptLoading.value = true
  receiptError.value = ''
  try {
    const blob = await getPurchaseReceipt(purchase.value.id)
    if (!blob.type.startsWith('application/pdf')) {
      receiptError.value = t('purchases.receiptError')
      notify.error(receiptError.value)
      return
    }
    const url = URL.createObjectURL(blob)
    const link = document.createElement('a')
    link.href = url
    link.target = '_blank'
    link.rel = 'noopener noreferrer'
    link.click()
    notify.success(t('purchases.receiptOpened'))
    window.setTimeout(() => URL.revokeObjectURL(url), 60000)
  } catch (caught) {
    const details = extractApiError(caught)
    if (details.status !== 401) {
      receiptError.value = details.message || t('purchases.receiptError')
      notify.error(receiptError.value)
    }
  } finally {
    receiptLoading.value = false
  }
}

watch(() => route.params.id, load, { immediate: true })
</script>

<template>
  <section class="space-y-4">
    <RouterLink
      :to="{ name: 'purchases' }"
      class="inline-flex min-h-11 items-center text-sm font-medium text-primary"
    >
      {{ t('purchases.back') }}
    </RouterLink>

    <LoadingState v-if="loading" />
    <ErrorState v-else-if="error" :message="error" @retry="load" />

    <template v-else-if="purchase">
      <header class="rounded-xl border border-border bg-card p-4">
        <div class="flex flex-wrap items-start justify-between gap-2">
          <div>
            <h1 class="text-xl font-bold">{{ purchase.invoice_no }}</h1>
            <p class="text-sm text-muted-foreground">{{ formatDate(purchase.sold_on) }}</p>
          </div>
          <StatusBadge :status="purchase.status" />
        </div>

        <dl class="mt-4 grid grid-cols-3 gap-2 text-sm">
          <div>
            <dt class="text-muted-foreground">{{ t('purchases.total') }}</dt>
            <dd class="font-semibold">{{ formatMoney(purchase.total) }}</dd>
          </div>
          <div>
            <dt class="text-muted-foreground">{{ t('purchases.paid') }}</dt>
            <dd class="font-semibold">{{ formatMoney(purchase.paid_total) }}</dd>
          </div>
          <div>
            <dt class="text-muted-foreground">{{ t('purchases.due') }}</dt>
            <dd class="font-semibold text-destructive">{{ formatMoney(purchase.due_amount) }}</dd>
          </div>
        </dl>

        <div class="mt-4 space-y-2">
          <AppButton variant="secondary" :loading="receiptLoading" @click="openReceipt">
            {{ receiptLoading ? t('purchases.receiptLoading') : t('purchases.receipt') }}
          </AppButton>
          <p v-if="receiptError" role="alert" class="text-sm text-destructive">
            {{ receiptError }}
          </p>
        </div>
      </header>

      <section class="space-y-2">
        <h2 class="text-lg font-semibold">{{ t('purchases.items') }}</h2>
        <EmptyState v-if="purchase.items.length === 0" :title="t('purchases.noItems')" />
        <ul v-else class="space-y-3">
          <li
            v-for="(item, index) in purchase.items"
            :key="`${item.product_name}-${index}`"
            class="rounded-xl border border-border bg-card p-4"
          >
            <div class="flex items-start justify-between gap-2">
              <p class="font-semibold">{{ item.product_name }}</p>
              <p class="font-semibold">{{ formatMoney(item.net_total) }}</p>
            </div>
            <dl class="mt-2 grid grid-cols-2 gap-2 text-sm">
              <div>
                <dt class="text-muted-foreground">{{ t('purchases.quantity') }}</dt>
                <dd>{{ formatQuantity(item.quantity) }} {{ unitLabel(item.unit) }}</dd>
              </div>
              <div>
                <dt class="text-muted-foreground">{{ t('purchases.unitPrice') }}</dt>
                <dd>{{ formatMoney(item.unit_price) }}</dd>
              </div>
            </dl>
          </li>
        </ul>
      </section>

      <section class="space-y-2">
        <h2 class="text-lg font-semibold">{{ t('purchases.payments') }}</h2>
        <EmptyState v-if="purchase.payments.length === 0" :title="t('purchases.noPayments')" />
        <ul v-else class="space-y-2">
          <li
            v-for="(payment, index) in purchase.payments"
            :key="`${payment.method}-${payment.paid_on}-${index}`"
            class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-border bg-card p-4"
          >
            <div>
              <p class="font-medium">{{ methodLabel(payment.method) }}</p>
              <p class="text-sm text-muted-foreground">{{ formatDate(payment.paid_on) }}</p>
            </div>
            <p class="font-semibold">{{ formatMoney(payment.amount) }}</p>
          </li>
        </ul>
      </section>
    </template>
  </section>
</template>
