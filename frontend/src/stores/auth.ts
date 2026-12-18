import { computed, ref } from 'vue'
import { defineStore } from 'pinia'
import { loginRequest, logoutRequest, meRequest } from '@/services/authService'
import type { CustomerSummary, MeData } from '@/types/portal'

/**
 * Portal authentication state.
 * The bearer token is kept in memory only (never localStorage/sessionStorage).
 */
export const useAuthStore = defineStore('auth', () => {
  const token = ref<string | null>(null)
  const customer = ref<CustomerSummary | null>(null)
  const me = ref<MeData | null>(null)

  const isAuthenticated = computed(() => token.value !== null)

  async function login(phone: string, password: string): Promise<void> {
    const data = await loginRequest(phone, password)
    token.value = data.token
    customer.value = data.customer
    me.value = null
  }

  async function loadMe(): Promise<MeData> {
    const data = await meRequest()
    me.value = data
    customer.value = { name: data.name, phone: data.phone }
    return data
  }

  async function logout(): Promise<void> {
    try {
      if (token.value) {
        await logoutRequest()
      }
    } catch {
      // The local session is cleared even when the network request fails.
    } finally {
      clearSession()
    }
  }

  function clearSession(): void {
    token.value = null
    customer.value = null
    me.value = null
  }

  return {
    token,
    customer,
    me,
    isAuthenticated,
    login,
    loadMe,
    logout,
    clearSession,
  }
})
