import { useToast } from 'vue-toastification'
import { useI18n } from '@/composables/useI18n'
import { extractApiError } from '@/services/api'

export function useNotify() {
  const toast = useToast()
  const { t } = useI18n()

  return {
    success(message: string): void {
      toast.success(message)
    },
    error(message?: string): void {
      toast.error(message || t('toast.error'))
    },
    info(message: string): void {
      toast.info(message)
    },
    warning(message: string): void {
      toast.warning(message)
    },
    apiError(error: unknown, fallback?: string): void {
      const details = extractApiError(error)
      if (details.status === 401) {
        return
      }
      const firstFieldError = Object.values(details.errors)
        .flat()
        .find((message) => message)
      toast.error(firstFieldError || details.message || fallback || t('toast.error'))
    },
  }
}
