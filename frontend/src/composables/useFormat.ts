import { computed } from 'vue'
import { useI18n } from './useI18n'

export function useFormat() {
  const { locale, t } = useI18n()
  const intlLocale = computed(() => (locale.value === 'bn' ? 'bn-BD' : 'en-BD'))

  function formatMoney(value: string): string {
    const numeric = Number(value)
    if (!Number.isFinite(numeric)) {
      return value
    }
    return new Intl.NumberFormat(intlLocale.value, {
      style: 'currency',
      currency: 'BDT',
      currencyDisplay: 'narrowSymbol',
      minimumFractionDigits: 2,
      maximumFractionDigits: 2,
    }).format(numeric)
  }

  function formatQuantity(value: string | number): string {
    const numeric = typeof value === 'number' ? value : Number(value)
    if (!Number.isFinite(numeric)) {
      return String(value)
    }
    return new Intl.NumberFormat(intlLocale.value, {
      minimumFractionDigits: 0,
      maximumFractionDigits: 3,
    }).format(numeric)
  }

  function formatDate(value: string | null | undefined): string {
    if (!value) {
      return t('common.notAvailable')
    }
    const parts = value.slice(0, 10).split('-')
    if (parts.length !== 3) {
      return value
    }
    const year = Number(parts[0])
    const month = Number(parts[1])
    const day = Number(parts[2])
    if (!year || !month || !day) {
      return value
    }
    const formatter = new Intl.DateTimeFormat(intlLocale.value, {
      day: '2-digit',
      month: '2-digit',
      year: 'numeric',
    })
    const formatted = formatter.formatToParts(new Date(year, month - 1, day))
    const get = (type: Intl.DateTimeFormatPartTypes): string =>
      formatted.find((part) => part.type === type)?.value ?? ''
    return `${get('day')}/${get('month')}/${get('year')}`
  }

  return { formatMoney, formatQuantity, formatDate }
}
