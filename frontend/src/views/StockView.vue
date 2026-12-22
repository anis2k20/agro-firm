<script setup lang="ts">
import { onMounted, ref } from 'vue'
import EmptyState from '@/components/EmptyState.vue'
import ErrorState from '@/components/ErrorState.vue'
import LoadingState from '@/components/LoadingState.vue'
import { useFormat } from '@/composables/useFormat'
import { useI18n } from '@/composables/useI18n'
import { useNotify } from '@/composables/useNotify'
import { extractApiError } from '@/services/api'
import { listStock } from '@/services/stockService'
import type { StockProduct } from '@/types/portal'

const { t } = useI18n()
const { formatMoney, formatQuantity } = useFormat()
const notify = useNotify()

const products = ref<StockProduct[]>([])
const loading = ref(true)
const error = ref('')

function unitLabel(unit: string): string {
  const key = `units.${unit}`
  const translated = t(key)
  return translated === key ? unit : translated
}

async function load(): Promise<void> {
  loading.value = true
  error.value = ''
  try {
    products.value = await listStock()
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
      <h1 class="text-xl font-bold">{{ t('stock.title') }}</h1>
    </header>

    <LoadingState v-if="loading" />
    <ErrorState v-else-if="error" :message="error" @retry="load" />
    <EmptyState
      v-else-if="products.length === 0"
      :title="t('stock.empty')"
      :description="t('stock.emptyHint')"
    />

    <ul v-else class="space-y-3">
      <li
        v-for="product in products"
        :key="`${product.product_name}-${product.unit}`"
        class="rounded-xl border border-border bg-card p-4 shadow-sm"
      >
        <div class="flex items-start justify-between gap-2">
          <div>
            <p class="text-base font-semibold">{{ product.product_name }}</p>
            <p class="text-sm text-muted-foreground">
              {{ t('stock.unit') }}: {{ unitLabel(product.unit) }}
            </p>
          </div>
          <p class="font-semibold">{{ formatMoney(product.price) }}</p>
        </div>

        <div class="mt-3 text-sm">
          <template v-if="typeof product.available === 'number'">
            <span class="text-muted-foreground">{{ t('stock.quantity') }}: </span>
            <span class="font-semibold">
              {{ formatQuantity(product.available) }} {{ unitLabel(product.unit) }}
            </span>
          </template>
          <template v-else-if="typeof product.available === 'boolean'">
            <span
              class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold"
              :class="
                product.available
                  ? 'bg-success-soft text-success-soft-foreground'
                  : 'bg-warning-soft text-warning-soft-foreground'
              "
            >
              {{ product.available ? t('stock.available') : t('stock.unavailable') }}
            </span>
          </template>
        </div>
      </li>
    </ul>
  </section>
</template>
