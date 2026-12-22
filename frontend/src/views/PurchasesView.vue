<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import AppButton from '@/components/AppButton.vue'
import EmptyState from '@/components/EmptyState.vue'
import ErrorState from '@/components/ErrorState.vue'
import LoadingState from '@/components/LoadingState.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import { useFormat } from '@/composables/useFormat'
import { useI18n } from '@/composables/useI18n'
import { useNotify } from '@/composables/useNotify'
import { extractApiError } from '@/services/api'
import { listPurchases } from '@/services/purchaseService'
import type { PaginationMeta, Purchase } from '@/types/portal'

const { t } = useI18n()
const { formatDate, formatMoney } = useFormat()
const notify = useNotify()

const purchases = ref<Purchase[]>([])
const meta = ref<PaginationMeta | null>(null)
const page = ref(1)
const loading = ref(true)
const error = ref('')

async function load(target = page.value): Promise<void> {
  loading.value = true
  error.value = ''
  try {
    const result = await listPurchases(target)
    purchases.value = result.data
    meta.value = result.meta
    page.value = result.meta.current_page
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

function goTo(next: number): void {
  if (!meta.value) {
    return
  }
  if (next < 1 || next > meta.value.last_page || next === page.value) {
    return
  }
  void load(next)
}

onMounted(() => {
  void load(1)
})
</script>

<template>
  <section class="space-y-4">
    <header>
      <h1 class="text-xl font-bold">{{ t('purchases.title') }}</h1>
    </header>

    <LoadingState v-if="loading" />
    <ErrorState v-else-if="error" :message="error" @retry="load(page)" />
    <EmptyState
      v-else-if="purchases.length === 0"
      :title="t('purchases.empty')"
      :description="t('purchases.emptyHint')"
    />

    <template v-else>
      <ul class="space-y-3">
        <li v-for="purchase in purchases" :key="purchase.id">
          <RouterLink
            :to="{ name: 'purchase-detail', params: { id: purchase.id } }"
            class="block rounded-xl border border-border bg-card p-4 shadow-sm transition hover:border-primary"
          >
            <div class="flex flex-wrap items-start justify-between gap-2">
              <div>
                <p class="text-base font-semibold text-foreground">{{ purchase.invoice_no }}</p>
                <p class="text-sm text-muted-foreground">
                  {{ formatDate(purchase.sold_on) }}
                </p>
              </div>
              <StatusBadge :status="purchase.status" />
            </div>

            <dl class="mt-3 grid grid-cols-3 gap-2 text-sm">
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
                <dd class="font-semibold text-destructive">
                  {{ formatMoney(purchase.due_amount) }}
                </dd>
              </div>
            </dl>
          </RouterLink>
        </li>
      </ul>

      <div v-if="meta && meta.last_page > 1" class="flex items-center justify-between gap-3 pt-1">
        <AppButton variant="secondary" :disabled="page <= 1" @click="goTo(page - 1)">
          {{ t('common.previous') }}
        </AppButton>
        <span class="text-sm text-muted-foreground">
          {{ t('common.page') }} {{ meta.current_page }} / {{ meta.last_page }}
        </span>
        <AppButton variant="secondary" :disabled="page >= meta.last_page" @click="goTo(page + 1)">
          {{ t('common.next') }}
        </AppButton>
      </div>
    </template>
  </section>
</template>
